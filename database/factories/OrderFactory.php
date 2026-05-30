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
     * Statefull counter, чтобы при массовой генерации заказов в один день
     * не натыкаться на коллизию UNIQUE-индекса `orders.number`. Production-код
     * использует {@see Order::generateNumber()} (mt_rand 6 цифр) с retry —
     * этого хватает на реальный трафик; в тестах же мы делаем сотни заказов
     * подряд в одну дату, и счётчик гарантирует строгую уникальность.
     */
    private static int $sequenceCounter = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Inline-уникальный номер в формате YYYYMMDD-NNNNNN.
        // Счётчик инкрементируется на каждый вызов и достигает 999_999.
        self::$sequenceCounter = (self::$sequenceCounter + 1) % 1_000_000;
        $number = sprintf('%s-%06d', Carbon::now()->format('Ymd'), self::$sequenceCounter);

        return [
            'number'         => $number,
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
