<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 18: Чекаут — заказ невозможен с пустой корзиной
// Validates: Requirements 6.3

namespace Tests\Feature\Properties\Order;

use App\Modules\Cart\Services\CartService;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\OrderService;
use DomainException;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property18EmptyCartCheckoutTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_place_with_empty_cart_throws_and_creates_no_order(): void
    {
        $cart = $this->app->make(CartService::class);
        $orders = new OrderService();

        $this
            ->forAll(
                Generator\choose(0, 99999999),
                Generator\elements(['Иванов И. И.', 'Петров П. П.', 'Сидоров С.С.']),
            )
            ->then(function (int $userIdSeed, string $name) use ($cart, $orders): void {
                $cart->clear();
                $beforeCount = Order::query()->count();

                $thrown = false;
                try {
                    $orders->place($cart, [
                        'full_name'      => $name,
                        'email'          => 'a@b.example',
                        'phone'          => '+71234567890',
                        'address'        => 'Test addr 1',
                        'payment_method' => Order::PAYMENT_ONLINE,
                    ], userId: null);
                } catch (DomainException $e) {
                    $thrown = true;
                    $this->assertStringContainsString('Cart is empty', $e->getMessage());
                }

                $this->assertTrue($thrown);
                $this->assertSame($beforeCount, Order::query()->count(),
                    'order создан при пустой корзине');
            });
    }
}
