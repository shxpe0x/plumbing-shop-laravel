<?php

declare(strict_types=1);

namespace Tests\Feature\Order;

use App\Models\User;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderItem;
use App\Modules\Order\Models\OrderStatusHistory;
use App\Modules\Order\Services\OrderService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;
use Throwable;

/**
 * Покрывает задачу 7.2: OrderService::place — атомарное создание заказа из
 * корзины, валидация наличия позиций, очистка корзины при успехе и откат
 * транзакции при сбое.
 *
 * Связь с требованиями (см. requirements.md):
 *  - Requirement 6.3 — заказ невозможен с пустой корзиной;
 *  - Requirement 6.5 — атомарное создание Order с уникальным номером и
 *    стартовым статусом «новый»; очистка корзины;
 *  - Requirement 6.6 — при сбое создание Order не происходит, корзина не
 *    очищается;
 *  - Requirement 14.3 — при создании заказа вставляется запись в
 *    `order_status_history` (`from=null → to=new`).
 */
final class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    /** Валидные данные формы CheckoutFormRequest. */
    private const VALID_FORM = [
        'full_name'      => 'Иванов Иван Иванович',
        'phone'          => '+79991234567',
        'email'          => 'buyer@example.test',
        'address'        => 'Россия, Москва, ул. Тестовая, д. 1, кв. 5',
        'payment_method' => Order::PAYMENT_ONLINE,
        'comment'        => 'Позвонить за час до доставки',
    ];

    public function test_place_throws_domain_exception_when_cart_is_empty(): void
    {
        $cart = $this->cartService();
        // Гарантируем, что корзина создана, но пуста.
        $cart->get();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Cart is empty');

        try {
            $this->orderService()->place($cart, self::VALID_FORM, null);
        } catch (Throwable $e) {
            // После исключения никаких побочных записей быть не должно.
            $this->assertSame(0, Order::query()->count(), 'Order не должен создаваться при пустой корзине.');
            $this->assertSame(0, OrderItem::query()->count());
            $this->assertSame(0, OrderStatusHistory::query()->count());

            throw $e;
        }
    }

    public function test_place_creates_order_with_items_history_and_clears_cart(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $cart = $this->cartService();

        $p1 = $this->makeProduct(price: '100.00', stock: 5, sku: 'SKU-A');
        $p2 = $this->makeProduct(price: '50.50', stock: 5, sku: 'SKU-B');

        $cart->add($p1->id, 2); // 200.00
        $cart->add($p2->id, 3); // 151.50  → итого 351.50

        $order = $this->orderService()->place($cart, self::VALID_FORM, $user->id);

        // Создан ровно один заказ.
        $this->assertSame(1, Order::query()->count());
        $this->assertTrue($order->exists);
        $this->assertSame(Order::STATUS_NEW, $order->status);
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame('Иванов Иван Иванович', $order->full_name);
        $this->assertSame('+79991234567', $order->phone);
        $this->assertSame('buyer@example.test', $order->email);
        $this->assertSame(Order::PAYMENT_ONLINE, $order->payment_method);
        $this->assertNotNull($order->placed_at);

        // Номер соответствует требуемому формату YYYYMMDD-XXXXXX (Req 6.5).
        $this->assertMatchesRegularExpression('/^\d{8}-\d{6}$/', $order->number);

        // Позиции и суммы.
        $items = $order->items()->orderBy('product_id')->get();
        $this->assertCount(2, $items);

        $byProduct = $items->keyBy('product_id');
        $this->assertSame(2, (int) $byProduct[$p1->id]->qty);
        $this->assertSame('100.00', (string) $byProduct[$p1->id]->unit_price);
        $this->assertSame('200.00', (string) $byProduct[$p1->id]->line_total);
        $this->assertSame('SKU-A', $byProduct[$p1->id]->sku_snapshot);

        $this->assertSame(3, (int) $byProduct[$p2->id]->qty);
        $this->assertSame('50.50', (string) $byProduct[$p2->id]->unit_price);
        $this->assertSame('151.50', (string) $byProduct[$p2->id]->line_total);
        $this->assertSame('SKU-B', $byProduct[$p2->id]->sku_snapshot);

        // total = subtotal = Σ line_total.
        $this->assertSame('351.50', (string) $order->fresh()->subtotal);
        $this->assertSame('351.50', (string) $order->fresh()->total);

        // История статусов: одна запись (null → new).
        $history = OrderStatusHistory::query()->where('order_id', $order->id)->get();
        $this->assertCount(1, $history);
        $this->assertNull($history->first()->from_status);
        $this->assertSame(Order::STATUS_NEW, $history->first()->to_status);
        $this->assertSame($user->id, $history->first()->actor_id);

        // Корзина очищена (Requirement 6.5).
        $userCart = Cart::query()->forUser($user->id)->first();
        $this->assertNotNull($userCart);
        $this->assertSame(0, CartItem::query()->where('cart_id', $userCart->id)->count());
    }

    public function test_place_retries_until_unique_number_succeeds(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $cart = $this->cartService();
        $product = $this->makeProduct(price: '99.99', stock: 5);
        $cart->add($product->id, 1);

        // Подменяем generateOrderNumber так, чтобы первые два вызова вернули
        // одинаковый номер (это вызовет UNIQUE-нарушение на втором), а третий
        // — новый. Заказ должен в итоге сохраниться (Requirement 6.5).
        $service = new class extends OrderService {
            public int $calls = 0;

            protected function generateOrderNumber(): string
            {
                $this->calls++;

                // Первые два вызова — один и тот же номер; затем генерируем новый.
                if ($this->calls <= 2) {
                    return '20260507-000042';
                }

                return '20260507-999999';
            }
        };

        // 1-й заказ занимает '20260507-000042' — не упадёт.
        $first = $service->place($cart, self::VALID_FORM, $user->id);
        $this->assertSame('20260507-000042', $first->number);
        $this->assertSame(1, $service->calls);

        // Заполняем корзину снова и вызываем place ещё раз: вызов вернёт тот
        // же занятый номер (коллизия), сервис должен повторить попытку и
        // успешно сохранить заказ под новым номером.
        $cart->add($product->id, 1);
        $second = $service->place($cart, self::VALID_FORM, $user->id);

        $this->assertSame('20260507-999999', $second->number);
        $this->assertSame(3, $service->calls, 'Должно быть ровно 3 вызова: 1-й занят первым заказом, 2-й — коллизия, 3-й — успех.');
        $this->assertSame(2, Order::query()->count());
    }

    public function test_place_rolls_back_when_item_persistence_fails(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $cart = $this->cartService();
        $product = $this->makeProduct(price: '10.00', stock: 5);
        $cart->add($product->id, 2);

        // Снимаем состояние корзины ДО попытки оформить заказ.
        $cartBefore = $cart->get();
        $itemsBefore = CartItem::query()->where('cart_id', $cartBefore->id)->count();
        $this->assertSame(1, $itemsBefore);

        // Подкласс сервиса бросает исключение во время вставки позиции
        // (имитация QueryException в реальной БД). Транзакция должна
        // откатиться: ни Order, ни OrderItem, ни история не сохраняются,
        // корзина остаётся прежней (Requirement 6.6).
        $service = new class extends OrderService {
            protected function persistOrderItem(Order $order, array $attributes): OrderItem
            {
                throw new RuntimeException('Simulated DB failure during item insert.');
            }
        };

        $thrown = null;
        try {
            $service->place($cart, self::VALID_FORM, $user->id);
        } catch (Throwable $e) {
            $thrown = $e;
        }

        $this->assertInstanceOf(RuntimeException::class, $thrown);

        // 1) Заказ не должен сохраниться.
        $this->assertSame(0, Order::query()->count(), 'Order не должен сохраняться при сбое (Requirement 6.6).');
        $this->assertSame(0, OrderItem::query()->count());
        $this->assertSame(0, OrderStatusHistory::query()->count());

        // 2) Корзина не очищена.
        $cartAfter = Cart::query()->find($cartBefore->id);
        $this->assertNotNull($cartAfter);
        $this->assertSame(
            $itemsBefore,
            CartItem::query()->where('cart_id', $cartAfter->id)->count(),
            'Корзина должна остаться нетронутой при сбое создания заказа (Requirement 6.6).'
        );
    }

    /**
     * Создаёт товар с указанной ценой/остатком/sku в свежей категории.
     */
    private function makeProduct(string $price = '100.00', int $stock = 5, ?string $sku = null): Product
    {
        $category = Category::query()->firstOrCreate(
            ['slug' => 'cat-' . uniqid('', true)],
            ['name' => 'Cat ' . uniqid('', true), 'parent_id' => null, 'position' => 0],
        );

        $sku ??= 'SKU-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

        return Product::create([
            'sku'          => $sku,
            'name'         => 'Product ' . $sku,
            'brand'        => 'TestBrand',
            'slug'         => 'p-' . strtolower($sku) . '-' . uniqid(),
            'description'  => 'desc',
            'price'        => $price,
            'stock'        => $stock,
            'category_id'  => $category->id,
            'availability' => 'in_stock',
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    private function cartService(): CartService
    {
        return app(CartService::class);
    }

    private function orderService(): OrderService
    {
        return new OrderService();
    }
}
