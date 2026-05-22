<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use Illuminate\Http\UploadedFile;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use RuntimeException;

/**
 * ImagePipelineService — пайплайн генерации картинок товара.
 *
 * Нефункциональное требование 22.2:
 *  - WEBP-вариант + JPEG-фоллбек на каждую исходную картинку.
 *  - Максимальная ширина 1920 px (с сохранением пропорций; масштабирование
 *    только вниз — узкие картинки не растягиваются).
 *  - Целевой размер файла ≤ 300 КБ. Алгоритм: стартуем с quality=85, при
 *    переполнении уменьшаем шагами по 5 до quality=50; если на quality=50
 *    всё ещё больше 300 КБ — записываем результат с минимальным качеством
 *    (best-effort, не теряя данные).
 *
 * Сервис намеренно не привязан к Eloquent-моделям и не пишет в БД —
 * это чистое преобразование файла. Хранение пути и привязка к товару
 * выполняются вызывающим кодом (см. задачу 13.2 — управление фото товара).
 */
final class ImagePipelineService
{
    /** Максимальная ширина выходного изображения в пикселях (Req 22.2). */
    public const MAX_WIDTH = 1920;

    /** Максимальный размер файла каждого варианта в байтах (Req 22.2: ≤ 300 КБ). */
    public const MAX_BYTES = 300 * 1024;

    /** Стартовое качество кодирования. */
    public const QUALITY_START = 85;

    /** Минимальное качество, до которого опускаемся в поиске размера. */
    public const QUALITY_MIN = 50;

    /** Шаг уменьшения качества. */
    public const QUALITY_STEP = 5;

    public function __construct(private ?ImageManager $manager = null)
    {
        $this->manager ??= new ImageManager(new Driver());
    }

    /**
     * Прочитать исходник, отресайзить (если нужно) и сохранить два варианта.
     *
     * @return array{webp: string, jpeg: string} абсолютные пути в файловой
     *                                           системе к сгенерированным
     *                                           файлам (с прямыми слэшами).
     *
     * @throws RuntimeException если каталог назначения недоступен или
     *                          исходный файл не читается.
     */
    public function process(string $sourcePath, string $destDir): array
    {
        if (! is_file($sourcePath) || ! is_readable($sourcePath)) {
            throw new RuntimeException("Source image is not readable: {$sourcePath}");
        }

        $this->ensureDirectory($destDir);

        $basename = pathinfo($sourcePath, PATHINFO_FILENAME);
        if ($basename === '' || $basename === '.') {
            $basename = 'image-'.uniqid('', true);
        }

        $image = $this->manager->decodePath($sourcePath);

        // Только уменьшение: картинки с шириной ≤ 1920 px остаются как есть.
        if ($image->width() > self::MAX_WIDTH) {
            $image = $image->scaleDown(width: self::MAX_WIDTH);
        }

        $webpPath = $this->joinPath($destDir, $basename.'.webp');
        $jpegPath = $this->joinPath($destDir, $basename.'.jpg');

        $this->encodeWithSizeBudget(
            $image,
            $webpPath,
            static fn (int $quality): WebpEncoder => new WebpEncoder(quality: $quality),
        );

        $this->encodeWithSizeBudget(
            $image,
            $jpegPath,
            static fn (int $quality): JpegEncoder => new JpegEncoder(quality: $quality),
        );

        return [
            'webp' => $webpPath,
            'jpeg' => $jpegPath,
        ];
    }

    /**
     * Удобный фасад для UploadedFile из контроллеров/FormRequest.
     *
     * @return array{webp: string, jpeg: string}
     */
    public function processUploaded(UploadedFile $file, string $destDir): array
    {
        $real = $file->getRealPath();
        if ($real === false) {
            throw new RuntimeException('Uploaded file has no readable path on disk');
        }

        return $this->process($real, $destDir);
    }

    /**
     * Подбирает quality для конкретного кодека до тех пор, пока размер не
     * вместится в бюджет, и записывает на диск. Если даже на минимальном
     * качестве размер превышает бюджет — записываем последний (наименьший)
     * результат: согласно Req 22.2 «не более 300 КБ» обеспечивается на
     * best-effort, и потеря картинки хуже, чем превышение бюджета.
     *
     * @param  callable(int): \Intervention\Image\Interfaces\EncoderInterface  $encoderFactory
     */
    private function encodeWithSizeBudget(
        ImageInterface $image,
        string $destPath,
        callable $encoderFactory,
    ): void {
        $smallestBytes = null;
        $smallestData = null;

        for (
            $quality = self::QUALITY_START;
            $quality >= self::QUALITY_MIN;
            $quality -= self::QUALITY_STEP
        ) {
            $encoded = (string) $image->encode($encoderFactory($quality));
            $bytes = strlen($encoded);

            if ($bytes <= self::MAX_BYTES) {
                $this->writeFile($destPath, $encoded);

                return;
            }

            if ($smallestBytes === null || $bytes < $smallestBytes) {
                $smallestBytes = $bytes;
                $smallestData = $encoded;
            }
        }

        // Бюджет не достигнут — пишем самый компактный из попыток.
        if ($smallestData !== null) {
            $this->writeFile($destPath, $smallestData);
        }
    }

    private function ensureDirectory(string $dir): void
    {
        if ($dir === '') {
            throw new RuntimeException('Destination directory must not be empty');
        }

        if (is_dir($dir)) {
            return;
        }

        if (! @mkdir($dir, 0o775, true) && ! is_dir($dir)) {
            throw new RuntimeException("Failed to create destination directory: {$dir}");
        }
    }

    private function joinPath(string $dir, string $name): string
    {
        $clean = rtrim(str_replace('\\', '/', $dir), '/');

        return $clean.'/'.$name;
    }

    private function writeFile(string $path, string $contents): void
    {
        $written = @file_put_contents($path, $contents);
        if ($written === false) {
            throw new RuntimeException("Failed to write image file: {$path}");
        }
    }
}
