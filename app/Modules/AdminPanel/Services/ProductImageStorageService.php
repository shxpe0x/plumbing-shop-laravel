<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Services;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use App\Modules\Catalog\Services\ImagePipelineService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Сервис для приёма фото товара и сохранения через ImagePipelineService.
 *
 * Кладёт оригинал во временную папку, прогоняет через пайплайн (WEBP + JPEG
 * до 300 КБ), копирует результаты в публичный диск
 * `storage/app/public/products/{product_id}/`, создаёт по записи в
 * `product_images`. Возвращает массив созданных моделей.
 */
final class ProductImageStorageService
{
    public function __construct(private readonly ImagePipelineService $pipeline)
    {
    }

    /**
     * Сохранить и зарегистрировать набор фотографий товара.
     *
     * @param  array<int, UploadedFile>  $files
     * @return list<ProductImage>
     */
    public function storeMany(Product $product, array $files): array
    {
        if ($files === []) {
            return [];
        }

        $publicDisk = Storage::disk('public');
        $relativeDir = 'products/'.$product->id;
        $publicDisk->makeDirectory($relativeDir);
        $absoluteDir = $publicDisk->path($relativeDir);

        $startPosition = (int) ($product->images()->max('position') ?? -1);

        $created = [];
        foreach ($files as $i => $file) {
            $startPosition++;
            $created[] = $this->storeOne($product, $file, $absoluteDir, $relativeDir, $startPosition);
        }

        return $created;
    }

    private function storeOne(
        Product $product,
        UploadedFile $file,
        string $absoluteDir,
        string $relativeDir,
        int $position,
    ): ProductImage {
        // Сохраним исходник во временный файл с ASCII-именем, чтобы избежать
        // проблем с кириллическими именами на Windows-FS.
        $tmpName = 'src-'.Str::random(12).'.'.($file->extension() ?: 'bin');
        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.$tmpName;

        $file->move(sys_get_temp_dir(), $tmpName);

        // Прогон через пайплайн (WEBP + JPEG ≤ 300 КБ).
        $result = $this->pipeline->process($tmpPath, $absoluteDir);

        // Удалим временный исходник — он больше не нужен.
        @unlink($tmpPath);

        // Главным считаем WEBP-вариант (его и пишем в product_images.path).
        // JPEG-фоллбек живёт рядом и используется Blade-партиалом `partials.picture`.
        $webpRel = $relativeDir.'/'.basename($result['webp']);

        [$width, $height] = @getimagesize($result['webp']) ?: [null, null];
        $bytes = @filesize($result['webp']) ?: 0;

        return ProductImage::create([
            'product_id' => $product->id,
            'path'       => $webpRel,
            'alt'        => $product->name ?: 'Фото товара',
            'position'   => $position,
            'mime'       => 'image/webp',
            'width'      => $width !== null ? (int) $width : 0,
            'height'     => $height !== null ? (int) $height : 0,
            'bytes'      => (int) $bytes,
        ]);
    }
}
