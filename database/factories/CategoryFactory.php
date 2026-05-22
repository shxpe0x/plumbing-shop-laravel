<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucfirst((string) fake()->unique()->words(2, true));

        return [
            'parent_id' => null,
            'name'      => $name,
            // Slug должен быть уникальным; добавим случайный суффикс,
            // потому что в тестах мы создаём много категорий и ru→en
            // транслитерации здесь не нужно.
            'slug'      => Str::slug($name).'-'.Str::random(6),
            'position'  => fake()->numberBetween(0, 100),
        ];
    }

    /**
     * Состояние «подкатегория» — указывает родителя.
     */
    public function childOf(Category $parent): static
    {
        return $this->state(fn () => ['parent_id' => $parent->id]);
    }
}
