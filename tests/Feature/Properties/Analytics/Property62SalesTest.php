<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 62: Аналитика — корректность продаж по группировке
// Validates: Requirements 17.1

namespace Tests\Feature\Properties\Analytics;

use App\Modules\Analytics\Services\AnalyticsService;
use App\Modules\Analytics\Services\DateRange;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderItem;
use Carbon\Carbon;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class Property62SalesTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_sales_revenue_equals_sum_of_line_totals_grouped_by_product(): void
    {
        $service = new AnalyticsService();

        $this
            ->forAll(
                Generator\choose(1, 3),  // orders
                Generator\choose(1, 3),  // items
            )
            ->then(function (int $orderCount, int $itemsPer) use ($service): void {
                Cache::flush();
                OrderItem::query()->delete();
                Order::query()->delete();

                $today = Carbon::today();
                $product = Product::factory()->create(['name' => 'Test SKU']);

                $expected = '0.00';
                for ($o = 0; $o < $orderCount; $o++) {
                    $order = Order::factory()->create([
                        'placed_at' => $today,
                        'status'    => Order::STATUS_NEW,
                    ]);
                    for ($i = 0; $i < $itemsPer; $i++) {
                        $line = '99.99';
                        $expected = bcadd($expected, $line, 2);
                        OrderItem::create([
                            'order_id'      => $order->id,
                            'product_id'    => $product->id,
                            'name_snapshot' => $product->name,
                            'sku_snapshot'  => $product->sku,
                            'unit_price'    => $line,
                            'qty'           => 1,
                            'line_total'    => $line,
                        ]);
                    }
                }

                $range = new DateRange($today->copy()->subDay(), $today);
                $report = $service->sales($range, AnalyticsService::GROUP_PRODUCT);

                $rows = $report['rows'];
                $this->assertNotEmpty($rows);

                $totalRevenue = '0.00';
                foreach ($rows as $row) {
                    $totalRevenue = bcadd($totalRevenue, $row['revenue'], 2);
                }
                $this->assertSame($expected, $totalRevenue);
            });
    }
}
