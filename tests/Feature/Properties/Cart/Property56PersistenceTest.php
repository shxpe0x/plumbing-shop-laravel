<?php

declare(strict_types=1);

// Feature: plumbing-shop, Integration test: персистентность корзины Registered_User
// Validates: Requirements 5.7, 5.8 (task 5.6)

namespace Tests\Feature\Properties\Cart;

use App\Models\User;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property56PersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_registered_user_cart_persists_in_database(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'is_published' => true]);

        $this->actingAs($user);

        /** @var CartService $svc */
        $svc = $this->app->make(CartService::class);
        $svc->add($product->id, 3);

        // Проверим, что корзина сохранена в БД с user_id и одной позицией.
        $this->assertDatabaseHas('carts', ['user_id' => $user->id]);
        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'qty' => 3]);
    }

    public function test_guest_cart_uses_session_id_not_user_id(): void
    {
        $product = Product::factory()->create(['stock' => 10, 'is_published' => true]);

        // Guest — без actingAs.
        /** @var CartService $svc */
        $svc = $this->app->make(CartService::class);
        $svc->add($product->id, 1);

        $cart = Cart::query()->whereNull('user_id')->whereNotNull('session_id')->first();
        $this->assertNotNull($cart, 'Гостевая корзина не создана с session_id');
        $this->assertSame(1, CartItem::query()->where('cart_id', $cart->id)->count());
    }
}
