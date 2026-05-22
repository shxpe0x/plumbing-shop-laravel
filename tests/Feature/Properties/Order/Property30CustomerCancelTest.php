<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 30: Отмена заказа клиентом
// Validates: Requirements 8.3, 8.4

namespace Tests\Feature\Properties\Order;

use App\Models\User;
use App\Modules\Order\Models\Order;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property30CustomerCancelTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_customer_can_cancel_only_from_new_or_processing(): void
    {
        $user = User::factory()->create();

        $this
            ->forAll(Generator\elements([
                Order::STATUS_NEW,
                Order::STATUS_PROCESSING,
                Order::STATUS_SHIPPED,
                Order::STATUS_DELIVERED,
                Order::STATUS_COMPLETED,
                Order::STATUS_CANCELLED,
            ]))
            ->then(function (string $status) use ($user): void {
                $order = Order::factory()->create([
                    'user_id' => $user->id,
                    'status'  => $status,
                ]);

                $resp = $this->actingAs($user)
                    ->post(route('account.orders.cancel', $order->id));

                $cancellable = in_array($status, Order::CANCELLABLE_BY_CUSTOMER, true);

                if ($cancellable) {
                    $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status,
                        "Из {$status} клиент должен мочь отменить");
                } else {
                    $this->assertSame($status, $order->fresh()->status,
                        "Из {$status} клиент НЕ должен мочь отменить");
                }
            });
    }
}
