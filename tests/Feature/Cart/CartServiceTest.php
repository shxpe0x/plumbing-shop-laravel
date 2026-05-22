<?php

declare(strict_types=1);

namespace Tests\Feature\Cart;

use App\Models\User;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Tests\TestCase;

/**
 * Покрывает задачу 5.1 (CartService) — Requirements 5.7, 5.8.
 */
final class CartServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $stock = 10, string $price = '199.99', bool $published = true): Product
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'cat-test-'.uniqid()],
            ['name' => 'Test category', 'parent_id' => null, 'position' => 0],
        );

        $sku = 'SKU-'.uniqid();

        return Product::create([
            'sku'          => $sku,
            'name'         => 'Test product '.$sku,
            'brand'        => 'TestBrand',
            'slug'         => 'p-'.$sku,
            'description'  => 'desc',
            'price'        => $price,
            'stock'        => $stock,
            'category_id'  => $category->id,
            'availability' => 'in_stock',
            'is_published' => $published,
            'published_at' => $published ? now() : null,
        ]);
    }

    private function service(): CartService
    {
        // CartService — singleton: важно получать его через контейнер,
        // чтобы он унаследовал текущий Request (с cookies, queued или нет).
        return app(CartService::class);
    }

    public function test_get_returns_same_cart_for_repeated_calls_for_guest(): void
    {
        $svc = $this->service();

        $cart1 = $svc->get();
        $cart2 = $svc->get();

        $this->assertSame($cart1->id, $cart2->id);
        $this->assertNull($cart1->user_id);
        $this->assertNotNull($cart1->session_id);
        $this->assertSame(1, Cart::query()->count());
    }

    public function test_get_returns_user_cart_when_authenticated(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $cart = $this->service()->get();

        $this->assertSame($user->id, $cart->user_id);
        $this->assertNull($cart->session_id);
    }

    public function test_get_queues_guest_cookie_when_missing(): void
    {
        Cookie::flushQueuedCookies();

        $cart = $this->service()->get();

        $queued = Cookie::queued(CartService::GUEST_COOKIE);
        $this->assertNotNull($queued, 'cart_session_id cookie должен быть поставлен в очередь.');
        $this->assertSame($cart->session_id, $queued->getValue());
    }

    public function test_add_inserts_item_with_price_snapshot(): void
    {
        $product = $this->makeProduct(stock: 5, price: '249.50');

        $item = $this->service()->add($product->id, 2);

        $this->assertSame(2, $item->qty);
        $this->assertSame('249.50', (string) $item->unit_price_snapshot);
        $this->assertSame($product->id, $item->product_id);
    }

    public function test_add_keeps_original_snapshot_when_price_changes_later(): void
    {
        $product = $this->makeProduct(stock: 5, price: '100.00');

        $this->service()->add($product->id, 1);

        // Цена товара изменилась — корзина должна сохранить старый снимок.
        $product->update(['price' => '999.99']);

        $this->service()->add($product->id, 1);

        $items = CartItem::query()->where('product_id', $product->id)->get();
        $this->assertCount(1, $items, 'Повторное добавление должно сливать в одну строку.');
        $this->assertSame(2, $items->first()->qty);
        $this->assertSame('100.00', (string) $items->first()->unit_price_snapshot);
    }

    public function test_add_throws_when_product_not_published(): void
    {
        $product = $this->makeProduct(stock: 5, published: false);

        $this->expectException(DomainException::class);
        $this->service()->add($product->id, 1);
    }

    public function test_add_throws_when_out_of_stock(): void
    {
        $product = $this->makeProduct(stock: 0);

        $this->expectException(DomainException::class);
        $this->service()->add($product->id, 1);
    }

    public function test_update_qty_zero_removes_item(): void
    {
        $product = $this->makeProduct(stock: 5);
        $item = $this->service()->add($product->id, 2);

        $this->service()->updateQty($item->id, 0);

        $this->assertNull(CartItem::query()->find($item->id));
    }

    public function test_update_qty_caps_at_stock_and_max(): void
    {
        $product = $this->makeProduct(stock: 3);
        $item = $this->service()->add($product->id, 1);

        $this->service()->updateQty($item->id, 999);

        $item->refresh();
        $this->assertSame(3, $item->qty, 'qty должен быть ограничен остатком.');
    }

    public function test_remove_deletes_item(): void
    {
        $product = $this->makeProduct(stock: 5);
        $item = $this->service()->add($product->id, 1);

        $this->service()->remove($item->id);

        $this->assertNull(CartItem::query()->find($item->id));
    }

    public function test_clear_removes_all_items_in_current_cart(): void
    {
        $p1 = $this->makeProduct();
        $p2 = $this->makeProduct();
        $svc = $this->service();
        $svc->add($p1->id, 1);
        $svc->add($p2->id, 1);

        $svc->clear();

        $cart = $svc->get();
        $this->assertSame(0, CartItem::query()->where('cart_id', $cart->id)->count());
    }

    public function test_subtotal_sums_line_totals(): void
    {
        $p1 = $this->makeProduct(stock: 5, price: '100.00');
        $p2 = $this->makeProduct(stock: 5, price: '50.50');

        $svc = $this->service();
        $svc->add($p1->id, 2); // 200.00
        $svc->add($p2->id, 3); // 151.50

        $cart = $svc->get()->fresh(['items']);
        $this->assertSame('351.50', $cart->subtotal());
    }

    public function test_merge_guest_cart_moves_items_to_user_cart_and_deletes_guest(): void
    {
        $product = $this->makeProduct(stock: 10, price: '50.00');

        // 1. Гость добавляет товар.
        $svc = $this->service();
        $svc->add($product->id, 2);
        $guestCart = $svc->get();
        $sessionId = $guestCart->session_id;
        $this->assertNotNull($sessionId);

        // 2. Логинится. Чтобы CartService получил нового пользователя в той же
        //    request-обёртке, обновим контейнер actingAs() и пересоздадим сервис.
        $user = User::factory()->create();
        $this->actingAs($user);

        // Сервис из контейнера теперь привязан к новому request с auth user.
        $svc = app(CartService::class);
        $svc->mergeGuestCart($sessionId, $user->id);

        // 3. Проверяем итог.
        $userCart = Cart::query()->forUser($user->id)->first();
        $this->assertNotNull($userCart, 'Должна появиться корзина пользователя.');
        $userItems = CartItem::query()->where('cart_id', $userCart->id)->get();
        $this->assertCount(1, $userItems);
        $this->assertSame($product->id, $userItems->first()->product_id);
        $this->assertSame(2, $userItems->first()->qty);
        $this->assertSame('50.00', (string) $userItems->first()->unit_price_snapshot);

        // Гостевая корзина удалена.
        $this->assertNull(Cart::query()->where('session_id', $sessionId)->first());
    }

    public function test_merge_guest_cart_sums_qty_on_overlap(): void
    {
        $product = $this->makeProduct(stock: 10);

        // Гость кладёт 2 шт.
        $svc = $this->service();
        $svc->add($product->id, 2);
        $sessionId = $svc->get()->session_id;
        $this->assertNotNull($sessionId);

        // Тот же пользователь до логина уже имел в БД корзину с 1 шт. этого товара.
        $user = User::factory()->create();
        $userCart = Cart::create(['user_id' => $user->id, 'session_id' => null]);
        CartItem::create([
            'cart_id'             => $userCart->id,
            'product_id'          => $product->id,
            'qty'                 => 1,
            'unit_price_snapshot' => '199.99',
        ]);

        $this->actingAs($user);
        app(CartService::class)->mergeGuestCart($sessionId, $user->id);

        $items = CartItem::query()->where('cart_id', $userCart->id)->get();
        $this->assertCount(1, $items, 'Пересекающиеся позиции должны слиться в одну.');
        $this->assertSame(3, $items->first()->qty, 'qty должен суммироваться.');
    }

    public function test_merge_guest_cart_is_noop_when_no_guest_cart(): void
    {
        $user = User::factory()->create();

        // Сценарий не должен бросать.
        app(CartService::class)->mergeGuestCart('non-existent-session-uuid', $user->id);

        $this->assertSame(0, CartItem::query()->count());
    }
}
