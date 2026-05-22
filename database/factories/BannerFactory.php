<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Catalog\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    protected $model = Banner::class;

    public const IMAGE_URLS = [
        'https://images.unsplash.com/photo-1620626011761-996317b8d101?w=1200',
        'https://images.unsplash.com/photo-1564540583246-934409427776?w=1200',
        'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14?w=1200',
        'https://images.unsplash.com/photo-1556910632-1dd9f6c5cd62?w=1200',
    ];

    public const TITLES = [
        'Сезонные скидки до 30%',
        'Летняя распродажа сантехники',
        'Новинки 2025: коллекция готова',
        'Бренды Roca и Grohe в наличии',
        'Душевые системы со скидкой 20%',
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title'        => fake()->randomElement(self::TITLES),
            'subtitle'     => fake()->sentence(6),
            'image_path'   => fake()->randomElement(self::IMAGE_URLS),
            'link_url'     => '/catalog',
            'is_published' => true,
            'published_at' => now()->subDays(fake()->numberBetween(0, 14)),
            'position'     => fake()->numberBetween(0, 100),
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn () => [
            'is_published' => false,
            'published_at' => null,
        ]);
    }
}
