<?php

declare(strict_types=1);

namespace Tests\Feature\Order;

use App\Models\User;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderItem;
use App\Modules\Order\Models\OrderStatusHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Покрывает задачу 7.1: модели Order, OrderItem, OrderStatusHistory.
 *
 * Проверяемые свойства (Requirements 6.1, 6.2, 6.5, 14.8):
 *  - формат уникального номера заказа `YYYYMMDD-XXXXXX`;
 *  - инвариант `orders.total = Σ order_items.line_total`
 *    через {@see Order::recalcTotal()};
 *  - корректная резолюция связей `items`, `history`, `user`, `product`, `actor`.
 */
final class OrderModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_number_matches_required_format(): void
    {
        $number = Order::generateNumber();

        $this->assertMatchesRegularExpression(
            '/^\d{8}-\d{6}$/',
            $number,
            'Номер заказа должен соответствовать формату YYYYMMDD-XXXXXX (Requirement 6.5).'
        );
    }

    public function test_generate_number_uses_provided_date(): void
    {
        $date = Carbon::create(2026, 5, 7, 12, 0, 0);

        $number = Order::generateNumber($date);

        $this->assertStringStartsWith(
            '20260507-',
            $number,
            'Префикс номера должен соответствовать дате аргумента.'
        );
        $this->assertMatchesRegularExpression('/^\d{8}-\d{6}$/', $number);
    }

    public function test_recalc_total_equals_sum_of_line_totals(): void
    {
        [$order, $productIds] = $this->makeOrderWithProducts();

        // Добавляем три позиции с разными ценами и количествами;
        // ожидаемая сумма total = 100*2 + 49.50*1 + 12.34*3 = 286.52.
        OrderItem::create([
            'order_id'      => $order->id,
            'product_id'    => $productIds[0],
            'name_snapshot' => 'P-1',
            'sku_snapshot'  => 'SKU-1',
            'unit_price'    => '100.00',
            'qty'           => 2,
            'line_total'    => '200.00',
        ]);
        OrderItem::create([
            'order_id'      => $order->id,
            'product_id'    => $productIds[1],
            'name_snapshot' => 'P-2',
            'sku_snapshot'  => 'SKU-2',
            'unit_price'    => '49.50',
            'qty'           => 1,
            'line_total'    => '49.50',
        ]);
        OrderItem::create([
            'order_id'      => $order->id,
            'product_id'    => $productIds[2],
            'name_snapshot' => 'P-3',
            'sku_snapshot'  => 'SKU-3',
            'unit_price'    => '12.34',
            'qty'           => 3,
            'line_total'    => '37.02',
        ]);

        $order->recalcTotal();

        $this->assertSame('286.52', (string) $order->fresh()->total);
    }

    public function test_recalc_total_handles_empty_order(): void
    {
        [$order] = $this->makeOrderWithProducts();

        $order->recalcTotal();

        $this->assertSame('0.00', (string) $order->fresh()->total);
    }

    public function test_relations_resolve_correctly(): void
    {
        [$order, $productIds, $userId] = $this->makeOrderWithProducts(linkUser: true);

        $item = OrderItem::create([
            'order_id'      => $order->id,
            'product_id'    => $productIds[0],
            'name_snapshot' => 'P-1',
            'sku_snapshot'  => 'SKU-1',
            'unit_price'    => '100.00',
            'qty'           => 1,
            'line_total'    => '100.00',
        ]);

        $earlier = OrderStatusHistory::create([
            'order_id'    => $order->id,
            'actor_id'    => $userId,
            'from_status' => null,
            'to_status'   => Order::STATUS_NEW,
            'at'          => Carbon::now()->subMinutes(5),
        ]);

        $latest = OrderStatusHistory::create([
            'order_id'    => $order->id,
            'actor_id'    => $userId,
            'from_status' => Order::STATUS_NEW,
            'to_status'   => Order::STATUS_PROCESSING,
            'at'          => Carbon::now(),
        ]);

        $order->refresh();

        // items() — корректная связь HasMany.
        $this->assertCount(1, $order->items);
        $this->assertTrue($order->items->first()->is($item));
        $this->assertTrue($item->order->is($order));
        $this->assertNotNull($item->product);
        $this->assertSame($productIds[0], $item->product->id);

        // history() — упорядочена по `at` убыванием (свежие сверху).
        $this->assertCount(2, $order->history);
        $this->assertTrue($order->history->first()->is($latest));
        $this->assertTrue($order->history->last()->is($earlier));

        // user() и actor() резолвятся в App\Models\User.
        $this->assertNotNull($order->user);
        $this->assertSame($userId, $order->user->id);
        $this->assertSame($userId, $latest->actor->id);

        // OrderStatusHistory не использует timestamps — created_at отсутствует.
        $this->assertFalse(
            (new OrderStatusHistory())->usesTimestamps(),
            'У OrderStatusHistory не должно быть `timestamps` — фиксируется только `at`.'
        );
    }

    public function test_scopes_filter_by_user_and_status(): void
    {
        [$orderA, , $userId] = $this->makeOrderWithProducts(linkUser: true);
        [$orderB] = $this->makeOrderWithProducts(linkUser: false);

        $orderA->update(['status' => Order::STATUS_PROCESSING]);
        $orderB->update(['status' => Order::STATUS_NEW]);

        $byUser = Order::query()->forUser($userId)->pluck('id')->all();
        $byStatus = Order::query()->withStatus(Order::STATUS_NEW)->pluck('id')->all();

        $this->assertSame([$orderA->id], $byUser);
        $this->assertSame([$orderB->id], $byStatus);
    }

    /**
     * Создаёт заказ и три товара в каталоге. Возвращает [Order, productIds, userId|null].
     *
     * @return array{0: Order, 1: list<int>, 2: int|null}
     */
    private function makeOrderWithProducts(bool $linkUser = false): array
    {
        $userId = null;
        if ($linkUser) {
            $userId = User::factory()->create()->id;
        }

        $rootCategoryId = DB::table('categories')->insertGetId([
            'parent_id'  => null,
            'name'       => 'TestCat-' . uniqid('', true),
            'slug'       => 'test-cat-' . uniqid('', true),
            'position'   => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $productIds = [];
        for ($i = 1; $i <= 3; $i++) {
            $suffix = uniqid('', true);
            $productIds[] = DB::table('products')->insertGetId([
                'sku'           => 'SKU-' . $suffix,
                'name'          => 'Product ' . $i,
                'brand'         => 'TestBrand',
                'slug'          => 'product-' . $suffix,
                'description'   => null,
                'price'         => '100.00',
                'stock'         => 10,
                'category_id'   => $rootCategoryId,
                'subcategory_id'=> null,
                'material'      => null,
                'color'         => null,
                'install_type'  => null,
                'availability'  => 'in_stock',
                'is_published'  => true,
                'published_at'  => now(),
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        }

        $order = Order::create([
            'number'         => Order::generateNumber(),
            'user_id'        => $userId,
            'full_name'      => 'Иванов Иван Иванович',
            'email'          => 'buyer@example.test',
            'phone'          => '+79991234567',
            'address'        => 'Россия, Москва, ул. Тестовая, 1',
            'payment_method' => Order::PAYMENT_ONLINE,
            'comment'        => null,
            'subtotal'       => '0.00',
            'total'          => '0.00',
            'status'         => Order::STATUS_NEW,
            'placed_at'      => now(),
        ]);

        return [$order, $productIds, $userId];
    }
}
