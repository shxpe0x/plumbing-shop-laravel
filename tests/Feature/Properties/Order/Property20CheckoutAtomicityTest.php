<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 20: Чекаут — атомарность сбоя
// Validates: Requirements 6.6

namespace Tests\Feature\Properties\Order;

use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderItem;
use App\Modules\Order\Services\OrderService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;
use Throwable;

/**
 * Property 20: Чекаут — атомарность сбоя.
 * Инжектируем сбой при сохранении OrderItem через subclass OrderService и
 * убеждаемся, что транзакция откатывается: ни Order, ни OrderItem не созданы,
 * корзина не очищена.
 */
final class Property20CheckoutAtomicityTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_failure_inside_place_rolls_back_everything(): void
    {
        $cart = $this->app->make(CartService::class);

        $this
            ->forAll(Generator\choose(1, 5))
            ->then(function (int $qty) use ($cart): void {
                $cart->clear();

                $p1 = Product::factory()->create(['price' => '100.00', 'stock' => 50]);
                $cart->add($p1->id, $qty);

                $beforeOrders = Order::query()->count();
                $beforeItems  = OrderItem::query()->count();
                $beforeCart   = $cart->get()->fresh('items')->items->count();

                // Subclass, который бросает на persistOrderItem.
                $service = new class extends OrderService {
                    protected function persistOrderItem(\App\Modules\Order\Models\Order $order, array $attributes): \App\Modules\Order\Models\OrderItem
                    {
                        throw new RuntimeException('inject failure');
                    }
                };

                $thrown = false;
                try {
                    $service->place($cart, [
                        'full_name'      => 'Test',
                        'email'          => 'a@b.example',
                        'phone'          => '+71234567890',
                        'address'        => 'Addr 1',
                        'payment_method' => Order::PAYMENT_ONLINE,
                    ], userId: null);
                } catch (Throwable) {
                    $thrown = true;
                }

                $this->assertTrue($thrown);
                $this->assertSame($beforeOrders, Order::query()->count(), 'Order создан при сбое');
                $this->assertSame($beforeItems, OrderItem::query()->count(), 'OrderItem остался при сбое');
                $this->assertSame($beforeCart, $cart->get()->fresh('items')->items->count(),
                    'корзина очищена несмотря на сбой');
            });
    }
}
