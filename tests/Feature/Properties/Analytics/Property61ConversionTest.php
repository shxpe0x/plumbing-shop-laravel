<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 61: Аналитика — корректность конверсии
// Validates: Requirements 17.4

namespace Tests\Feature\Properties\Analytics;

use App\Modules\Analytics\Models\PageView;
use App\Modules\Analytics\Services\AnalyticsService;
use App\Modules\Analytics\Services\DateRange;
use App\Modules\Order\Models\Order;
use Carbon\Carbon;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class Property61ConversionTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_conversion_counters_match_event_counts_on_paths_and_orders(): void
    {
        $service = new AnalyticsService();

        $this
            ->forAll(
                Generator\choose(0, 4),
                Generator\choose(0, 4),
                Generator\choose(0, 3),
            )
            ->then(function (int $cartVisits, int $checkoutsStarted, int $ordersPlaced) use ($service): void {
                Cache::flush();
                PageView::query()->delete();
                Order::query()->delete();

                $today = Carbon::today();
                for ($i = 0; $i < $cartVisits; $i++) {
                    PageView::create([
                        'path'      => '/cart',
                        'user_id'   => null,
                        'ip_hash'   => 'x',
                        'session_id'=> "s{$i}",
                        'viewed_at' => $today,
                    ]);
                }
                for ($i = 0; $i < $checkoutsStarted; $i++) {
                    PageView::create([
                        'path'      => '/checkout',
                        'user_id'   => null,
                        'ip_hash'   => 'x',
                        'session_id'=> "co{$i}",
                        'viewed_at' => $today,
                    ]);
                }
                for ($i = 0; $i < $ordersPlaced; $i++) {
                    Order::factory()->create(['placed_at' => $today, 'status' => Order::STATUS_NEW]);
                }

                $range = new DateRange($today->copy()->subDay(), $today);
                $report = $service->conversion($range);

                $this->assertSame($cartVisits, $report['cart_visits']);
                $this->assertSame($checkoutsStarted, $report['checkouts_started']);
                $this->assertSame($ordersPlaced, $report['orders_placed']);
            });
    }
}
