<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /** @var int Постоянный счётчик для уникальных артикулов в рамках одного процесса */
    private static int $skuCounter = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst((string) fake()->unique()->words(3, true));
        self::$skuCounter++;

        return [
            'sku'            => 'SKU-'.Str::upper(Str::random(6)).'-'.self::$skuCounter,
            'name'           => $name,
            'brand'          => fake()->randomElement([
                'Grohe', 'Hansgrohe', 'Roca', 'Cersanit', 'IDDIS', 'Lemark', 'Kludi', 'Roxen',
            ]),
            'slug'           => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'description'    => fake()->paragraph(4),
            'price'          => fake()->numberBetween(1_000, 150_000),
            'stock'          => fake()->numberBetween(0, 50),
            'category_id'    => Category::factory(),
            'subcategory_id' => null,
            'material'       => fake()->randomElement(['Латунь', 'Сталь', 'Керамика', 'Пластик', 'Хром']),
            'color'          => fake()->randomElement(['Хром', 'Белый', 'Чёрный', 'Золотой', 'Графит']),
            'install_type'   => fake()->randomElement(['Настенный', 'Напольный', 'Встраиваемый']),
            'availability'   => fake()->randomElement(['in_stock', 'on_order']),
            'is_published'   => true,
            'published_at'   => now()->subDays(fake()->numberBetween(0, 30)),
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn () => [
            'is_published' => false,
            'published_at' => null,
        ]);
    }

    public function inCategory(Category $category): static
    {
        return $this->state(fn () => ['category_id' => $category->id]);
    }
}
