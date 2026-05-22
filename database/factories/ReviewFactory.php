<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Review\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    protected $model = Review::class;

    private const TEXTS = [
        'Отличное качество, доставили быстро. Рекомендую!',
        'Подошёл идеально под мой ремонт, в реальности выглядит даже лучше, чем на фото.',
        'Покупал в этом магазине второй раз — сервис на высоте, цены адекватные.',
        'Установили без проблем, работает тихо и не подтекает. Отдельное спасибо консультанту.',
        'Соотношение цены и качества — то, что искал. Доволен покупкой.',
        'Вода течёт ровно, ручка плавная. За свои деньги — отлично.',
        'Курьер привёз вовремя, упаковка целая, всё в комплекте.',
        'Использую уже месяц, никаких нареканий. Качество соответствует бренду.',
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kind'      => Review::KIND_PRODUCT,
            'product_id' => null,
            'user_id'   => User::factory(),
            'rating'    => fake()->randomElement([4, 4, 4, 5, 5, 5, 3]),
            'text'      => fake()->randomElement(self::TEXTS),
            'status'    => Review::STATUS_APPROVED,
            'rejection_reason' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => Review::STATUS_PENDING]);
    }

    public function shop(): static
    {
        return $this->state(fn () => [
            'kind'       => Review::KIND_SHOP,
            'product_id' => null,
        ]);
    }
}
