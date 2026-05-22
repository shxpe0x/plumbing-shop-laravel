<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Http\Requests;

use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Форма создания/редактирования товара (Req 13.4, 13.5, 13.6, 13.2, 13.3, 20.7, 20.8).
 *
 * Поля товара: name (1..200), sku (1..50, уникальный), brand (1..100),
 * description (≤5000), price (0,01..9 999 999,99), stock (0..999 999),
 * category_id, subcategory_id, ... — всё уже валидируется правилами.
 *
 * Дополнительно: `photos[]` — multipart-загрузка фотографий товара:
 *  - JPEG / PNG / WEBP, ≤ 5 МБ, ≤ 10 фотографий (Req 13.2);
 *  - актуальный MIME сверяется через `finfo_file($tmp_path)` (Req 20.7, 20.8);
 *  - разрешение 200×200 .. 4000×4000 px (Req 13.2);
 *  - per-file ошибка с указанием конкретного нарушения (Req 13.3, 20.8).
 *
 * Поля формы при ошибке валидации сохраняются (поведение Laravel
 * `withInput`/`old()`), товар не сохраняется (Req 13.5).
 */
final class ProductFormRequest extends FormRequest
{
    /** Максимальный размер одной фотографии в килобайтах (Laravel rule «max:N»). */
    public const PHOTO_MAX_KB = 5 * 1024;

    /** Максимальное число фотографий на товар (Req 13.2). */
    public const PHOTOS_MAX_COUNT = 10;

    /** Минимальная ширина/высота загружаемой фотографии в пикселях (Req 13.2). */
    public const PHOTO_MIN_DIMENSION = 200;

    /** Максимальная ширина/высота загружаемой фотографии в пикселях (Req 13.2). */
    public const PHOTO_MAX_DIMENSION = 4000;

    /**
     * Соответствие сообщённого MIME и реально определённого `finfo`.
     * Карта учитывает и нестандартные значения, которые отдают браузеры.
     *
     * @var array<string, list<string>>
     */
    public const ALLOWED_MIME_MAP = [
        'image/jpeg' => ['image/jpeg', 'image/pjpeg'],
        'image/png'  => ['image/png',  'image/x-png'],
        'image/webp' => ['image/webp'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $productId = $this->route('id');
        $skuRule = ['required', 'string', 'min:1', 'max:50'];
        $skuRule[] = $productId
            ? Rule::unique('products', 'sku')->ignore($productId)
            : Rule::unique('products', 'sku');

        return [
            'name'           => ['required', 'string', 'min:1', 'max:200'],
            'sku'            => $skuRule,
            'brand'          => ['required', 'string', 'min:1', 'max:100'],
            'description'    => ['nullable', 'string', 'max:5000'],
            'price'          => ['required', 'numeric', 'min:0.01', 'max:9999999.99'],
            'stock'          => ['required', 'integer', 'min:0', 'max:999999'],
            'category_id'    => ['required', 'integer', 'exists:categories,id'],
            'subcategory_id' => ['nullable', 'integer', 'exists:categories,id'],
            'material'       => ['nullable', 'string', 'max:100'],
            'color'          => ['nullable', 'string', 'max:100'],
            'install_type'   => ['nullable', 'string', 'max:100'],
            'availability'   => ['nullable', 'in:in_stock,on_order'],
            'is_published'   => ['nullable', 'boolean'],

            // Фото-загрузка — массив до 10 файлов.
            'photos'   => ['nullable', 'array', 'max:'.self::PHOTOS_MAX_COUNT],
            'photos.*' => [
                'file',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.self::PHOTO_MAX_KB,
                'dimensions:min_width='.self::PHOTO_MIN_DIMENSION
                    .',min_height='.self::PHOTO_MIN_DIMENSION
                    .',max_width='.self::PHOTO_MAX_DIMENSION
                    .',max_height='.self::PHOTO_MAX_DIMENSION,
            ],
        ];
    }

    /**
     * Дополнительная проверка после стандартных правил:
     *  - проверяет, что общее число фотографий после операции ≤ 10
     *    (учитывая уже сохранённые) — Req 13.2;
     *  - сверяет реальный MIME через `finfo_file` с заявленным (Req 20.7, 20.8).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $files = $this->getValidPhotos();
            if ($files === []) {
                return;
            }

            // Total count vs already-saved images.
            $existing = 0;
            $productId = $this->route('id');
            if ($productId) {
                /** @var Product|null $product */
                $product = Product::query()->find($productId);
                if ($product !== null) {
                    $existing = (int) $product->images()->count();
                }
            }

            if ($existing + count($files) > self::PHOTOS_MAX_COUNT) {
                $v->errors()->add('photos', sprintf(
                    'Превышен лимит фотографий: всего на товар не более %d (уже загружено %d).',
                    self::PHOTOS_MAX_COUNT,
                    $existing,
                ));
            }

            foreach ($files as $i => $file) {
                $tmp = $file->getRealPath();
                if ($tmp === false || ! is_file($tmp)) {
                    $v->errors()->add("photos.$i", 'Не удалось прочитать загруженный файл.');
                    continue;
                }

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                if ($finfo === false) {
                    continue;
                }

                $actualMime = finfo_file($finfo, $tmp);
                finfo_close($finfo);

                if ($actualMime === false || ! is_string($actualMime)) {
                    $v->errors()->add("photos.$i", 'Не удалось определить тип файла.');
                    continue;
                }

                $declaredMime = (string) $file->getMimeType();
                $allowedActual = self::ALLOWED_MIME_MAP[$declaredMime] ?? null;
                $isWhitelisted = array_key_exists($declaredMime, self::ALLOWED_MIME_MAP)
                    && $allowedActual !== null
                    && in_array($actualMime, $allowedActual, true);

                if (! $isWhitelisted) {
                    $v->errors()->add("photos.$i", sprintf(
                        'Тип файла %s не совпадает с заявленным %s. Разрешены JPEG, PNG и WEBP.',
                        $actualMime,
                        $declaredMime,
                    ));
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku.unique' => 'Артикул уже используется другим товаром.',
            'photos.max' => 'Не более :max фотографий на товар.',
            'photos.*.mimetypes' => 'Допустимые форматы: JPEG, PNG, WEBP.',
            'photos.*.max'       => 'Размер каждой фотографии не должен превышать 5 МБ.',
            'photos.*.dimensions' => 'Разрешение фото — от 200×200 до 4000×4000 пикселей.',
        ];
    }

    /**
     * Список загруженных фотографий, преобразованный в массив UploadedFile.
     *
     * @return array<int, UploadedFile>
     */
    public function getValidPhotos(): array
    {
        /** @var mixed $raw */
        $raw = $this->file('photos');

        if ($raw === null) {
            return [];
        }

        if ($raw instanceof UploadedFile) {
            return [$raw];
        }

        $out = [];
        foreach ((array) $raw as $f) {
            if ($f instanceof UploadedFile && $f->isValid()) {
                $out[] = $f;
            }
        }

        return $out;
    }
}
