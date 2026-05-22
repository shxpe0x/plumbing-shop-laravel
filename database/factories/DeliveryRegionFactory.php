<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\AdminPanel\Models\DeliveryRegion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryRegion>
 */
class DeliveryRegionFactory extends Factory
{
    protected $model = DeliveryRegion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $minDays = fake()->numberBetween(1, 7);

        return [
            'name'              => fake()->unique()->city(),
            'tariff'            => fake()->numberBetween(350, 1500),
            'delivery_days_min' => $minDays,
            'delivery_days_max' => $minDays + fake()->numberBetween(0, 5),
            'is_active'         => true,
        ];
    }
}
