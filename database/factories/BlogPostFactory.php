<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Content\Models\BlogPost;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BlogPost>
 */
class BlogPostFactory extends Factory
{
    protected $model = BlogPost::class;

    public const COVER_URLS = [
        'https://images.unsplash.com/photo-1556909114-44e3e9399a2f?w=1200',
        'https://images.unsplash.com/photo-1556910632-1dd9f6c5cd62?w=1200',
        'https://images.unsplash.com/photo-1565538810643-b5bdb714032a?w=1200',
        'https://images.unsplash.com/photo-1620626011761-996317b8d101?w=1200',
        'https://images.unsplash.com/photo-1552321554-5fefe8c9ef14?w=1200',
    ];

    public const TITLES = [
        'Как выбрать смеситель для кухни: 5 ключевых критериев',
        'Установка унитаза своими руками — пошаговое руководство',
        'Уход за акриловой ванной: советы от мастера',
        'Сравнение душевых систем: тропический душ или классика',
        'Полировка хромированной сантехники: что использовать',
        'Тренды дизайна ванной комнаты 2025 года',
        'Ремонт капающего смесителя за 15 минут',
        'Натуральный камень или керамика: что выбрать для раковины',
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->randomElement(self::TITLES);

        return [
            'title'           => $title,
            'slug'            => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'body'            => fake()->paragraphs(6, true),
            'cover_image_url' => fake()->randomElement(self::COVER_URLS),
            'category'        => fake()->randomElement(BlogPost::CATEGORIES),
            'author_id'       => User::factory(),
            'is_published'    => true,
            'published_at'    => now()->subDays(fake()->numberBetween(0, 30)),
        ];
    }
}
