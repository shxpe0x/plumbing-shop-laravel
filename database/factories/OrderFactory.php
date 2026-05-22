<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Order\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number'         => Order::generateNumber(Carbon::now()),
            'user_id'        => User::factory(),
            'full_name'      => fake()->name(),
            'email'          => fake()->safeEmail(),
            'phone'          => '+79' . str_pad((string) fake()->numberBetween(0, 999_999_999), 9, '0', STR_PAD_LEFT),
            'address'        => fake()->address(),
            'payment_method' => fake()->randomElement([Order::PAYMENT_ONLINE, Order::PAYMENT_ON_DELIVERY]),
            'comment'        => null,
            'subtotal'       => '0.00',
            'total'          => '0.00',
            'status'         => Order::STATUS_NEW,
            'placed_at'      => Carbon::now(),
        ];
    }
}
