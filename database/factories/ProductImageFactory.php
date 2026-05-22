<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductImage>
 *
 * Колонка `external_url` (миграция add_external_url_to_product_images_table)
 * содержит прямые URL Unsplash-изображений; `path` остаётся для совместимости
 * с уже сохранёнными загруженными файлами.
 */
class ProductImageFactory extends Factory
{
    protected $model = ProductImage::class;

    /** Универсальный пул URL — на случай если категория не задана. */
    public const GENERIC_URLS = [
        'https://images.unsplash.com/photo-1620626011761-996317b8d101?w=800',
        'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14?w=800',
        'https://images.unsplash.com/photo-1584622781867-bc4b66042f86?w=800',
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $url = fake()->randomElement(self::GENERIC_URLS);

        return [
            'product_id'   => Product::factory(),
            'path'         => $url, // дублируем URL и в path (Storefront-шаблоны сначала смотрят на http(s)).
            'external_url' => $url,
            'alt'          => fake()->words(3, true),
            'position'     => fake()->numberBetween(0, 9),
            'mime'         => 'image/jpeg',
            'width'        => 800,
            'height'       => 800,
            'bytes'        => 200_000,
        ];
    }

    /**
     * Использовать конкретный URL Unsplash из переданного списка.
     *
     * @param  list<string>  $urls
     */
    public function fromUrls(array $urls): static
    {
        return $this->state(function () use ($urls): array {
            $url = $urls[array_rand($urls)];
            return [
                'path'         => $url,
                'external_url' => $url,
            ];
        });
    }
}
