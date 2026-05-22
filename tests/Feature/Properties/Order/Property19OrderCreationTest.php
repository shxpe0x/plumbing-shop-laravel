<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 19: Чекаут — корректность создания заказа
// Validates: Requirements 6.5

namespace Tests\Feature\Properties\Order;

use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\OrderService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property19OrderCreationTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_place_creates_order_clears_cart_total_equals_sum_of_line_totals(): void
    {
        $cart = $this->app->make(CartService::class);
        $orders = new OrderService();

        $this
            ->forAll(
                Generator\choose(1, 5),
                Generator\choose(1, 5),
            )
            ->then(function (int $q1, int $q2) use ($cart, $orders): void {
                $cart->clear();

                $p1 = Product::factory()->create(['price' => '100.00', 'stock' => 99]);
                $p2 = Product::factory()->create(['price' => '50.00', 'stock' => 99]);
                $cart->add($p1->id, $q1);
                $cart->add($p2->id, $q2);

                $beforeOrders = Order::query()->count();
                $order = $orders->place($cart, [
                    'full_name'      => 'Иван Иванов',
                    'email'          => 'i@i.example',
                    'phone'          => '+71234567890',
                    'address'        => 'г. Москва, ул. 1',
                    'payment_method' => Order::PAYMENT_ONLINE,
                ], userId: null);

                $this->assertSame($beforeOrders + 1, Order::query()->count());
                $this->assertSame(Order::STATUS_NEW, $order->status);
                $this->assertMatchesRegularExpression('/^\d{8}-\d{6}$/', $order->number);

                // total = Σ line_total
                $expected = bcadd(
                    bcmul((string) $q1, '100.00', 2),
                    bcmul((string) $q2, '50.00', 2),
                    2,
                );
                $this->assertSame($expected, (string) $order->total);

                // Корзина очищена
                $this->assertCount(0, $cart->get()->fresh('items')->items);
            });
    }
}
