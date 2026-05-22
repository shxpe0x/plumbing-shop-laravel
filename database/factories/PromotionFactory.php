<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promotion>
 */
class PromotionFactory extends Factory
{
    protected $model = Promotion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->subDays(fake()->numberBetween(0, 5));
        $endsAt   = (clone $startsAt)->addDays(fake()->numberBetween(7, 30));

        return [
            'product_id'       => Product::factory(),
            'kind'             => fake()->randomElement(['temporary', 'daily']),
            'discount_percent' => fake()->randomElement([10, 15, 20, 25, 30]),
            'discount_fixed'   => null,
            'starts_at'        => $startsAt,
            'ends_at'          => $endsAt,
            'is_published'     => true,
        ];
    }
}
