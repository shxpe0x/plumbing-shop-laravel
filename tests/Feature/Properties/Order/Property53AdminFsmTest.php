<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 53: Заказы-админ — конечный автомат статусов
// Validates: Requirements 14.2, 14.3, 14.4

namespace Tests\Feature\Properties\Order;

use App\Models\User;
use App\Modules\AdminPanel\Http\Controllers\AdminOrderController;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderStatusHistory;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property53AdminFsmTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_only_allowed_statuses_accepted_history_recorded_on_success(): void
    {
        $admin = User::factory()->administrator()->create();

        $this
            ->forAll(Generator\elements([
                ...AdminOrderController::ADMIN_STATUSES,
                'unknown_status',
                'random123',
                '',
            ]))
            ->then(function (string $newStatus) use ($admin): void {
                $order = Order::factory()->create(['status' => Order::STATUS_NEW]);
                $beforeHistory = OrderStatusHistory::query()->where('order_id', $order->id)->count();

                $resp = $this->actingAs($admin)
                    ->post(route('admin.orders.status', $order->id), ['status' => $newStatus]);

                $isValid = in_array($newStatus, AdminOrderController::ADMIN_STATUSES, true)
                    && $newStatus !== Order::STATUS_NEW; // равный текущему — отказ (Req 14.4)

                if ($isValid) {
                    $this->assertSame($newStatus, $order->fresh()->status);
                    $this->assertSame(
                        $beforeHistory + 1,
                        OrderStatusHistory::query()->where('order_id', $order->id)->count(),
                        "история не дописана при успешном переходе → {$newStatus}",
                    );
                } else {
                    $this->assertSame(Order::STATUS_NEW, $order->fresh()->status,
                        "недопустимый/равный текущему {$newStatus}: статус сменился");
                    $this->assertSame($beforeHistory,
                        OrderStatusHistory::query()->where('order_id', $order->id)->count(),
                        "недопустимый {$newStatus}: история дописана");
                }
            });
    }
}
