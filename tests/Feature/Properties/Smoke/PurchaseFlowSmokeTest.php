<?php

declare(strict_types=1);

// Feature: plumbing-shop, Smoke полного потока покупки (task 22.2)
// Validates: Requirements 6.5, 7.5, 8.3, 14.5

namespace Tests\Feature\Properties\Smoke;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class PurchaseFlowSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_purchase_flow_from_register_to_cancel(): void
    {
        $product = Product::factory()->create([
            'price' => '500.00',
            'stock' => 5,
            'is_published' => true,
        ]);

        // 1. Регистрация (упрощённо: создаём пользователя сразу).
        $user = User::factory()->create([
            'email' => 'smoke@plumbing.test',
            'password' => Hash::make('Pa55word!'),
            'status' => User::STATUS_ACTIVE,
        ]);

        // 2. Логин.
        $resp = $this->post('/login', [
            'email' => 'smoke@plumbing.test',
            'password' => 'Pa55word!',
        ]);
        $resp->assertRedirect();
        $this->assertAuthenticatedAs($user);

        // 3. Открыть карточку товара.
        $this->get('/product/'.$product->slug)->assertStatus(200);

        // 4. Добавить в корзину.
        $this->post('/cart/items', [
            'product_id' => $product->id,
            'qty'        => 2,
        ])->assertOk();

        $this->get('/cart')->assertSee($product->name);

        // 5. Оформить заказ.
        $this->post('/checkout', [
            'full_name'      => 'Smoke User',
            'phone'          => '+71112223344',
            'email'          => 'smoke@plumbing.test',
            'address'        => 'г. Москва, ул. Smoke 1',
            'payment_method' => Order::PAYMENT_ONLINE,
        ])->assertRedirect();

        $order = Order::query()->first();
        $this->assertNotNull($order);
        $this->assertSame(Order::STATUS_NEW, $order->status);
        $this->assertSame('1000.00', (string) $order->total);

        // 6. Подтверждение заказа.
        $this->get(route('checkout.confirm', $order->number))
            ->assertSee($order->number);

        // 7. ЛК: список заказов.
        $this->get('/account/orders')
            ->assertSee($order->number);

        // 8. Отмена заказа клиентом (Req 8.3).
        $this->post(route('account.orders.cancel', $order->id))
            ->assertRedirect();
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
    }
}
