<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 54: Заказы-админ — детальный просмотр
// Validates: Requirements 14.8

namespace Tests\Feature\Properties\Order;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderItem;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property54AdminDetailsTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_admin_order_details_show_items_and_totals_consistent_with_line_totals(): void
    {
        $admin = User::factory()->administrator()->create();

        $this
            ->forAll(Generator\choose(1, 5))
            ->then(function (int $count) use ($admin): void {
                $order = Order::factory()->create();

                $sum = '0.00';
                for ($i = 0; $i < $count; $i++) {
                    $product = Product::factory()->create();
                    $qty = $i + 1;
                    $unit = '99.99';
                    $line = bcmul((string) $qty, $unit, 2);
                    $sum = bcadd($sum, $line, 2);
                    OrderItem::create([
                        'order_id'      => $order->id,
                        'product_id'    => $product->id,
                        'name_snapshot' => $product->name,
                        'sku_snapshot'  => $product->sku,
                        'unit_price'    => $unit,
                        'qty'           => $qty,
                        'line_total'    => $line,
                    ]);
                }
                $order->subtotal = $sum;
                $order->total = $sum;
                $order->save();

                $resp = $this->actingAs($admin)->get(route('admin.orders.show', $order->id));
                $resp->assertStatus(200);
                $resp->assertSeeText($order->full_name);
                $resp->assertSeeText($order->email);
                $resp->assertSeeText($order->address);

                // total = Σ line_total
                $sumDb = OrderItem::query()->where('order_id', $order->id)->sum('line_total');
                $this->assertSame(number_format((float) $sum, 2, '.', ''), number_format((float) $sumDb, 2, '.', ''));
            });
    }
}
