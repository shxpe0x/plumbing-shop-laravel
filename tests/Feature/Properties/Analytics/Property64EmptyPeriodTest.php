<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 64: Аналитика — пустой период
// Validates: Requirements 17.8

namespace Tests\Feature\Properties\Analytics;

use App\Modules\Analytics\Services\AnalyticsService;
use App\Modules\Analytics\Services\DateRange;
use Carbon\Carbon;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property64EmptyPeriodTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_empty_period_returns_zero_counters_with_no_data_flag(): void
    {
        $service = new AnalyticsService();

        $this
            ->forAll(Generator\choose(1, 30))
            ->then(function (int $days) use ($service): void {
                $end = Carbon::today()->subDays(365); // далеко в прошлом — данных нет
                $range = new DateRange($end->copy()->subDays($days), $end);

                $traffic = $service->traffic($range);
                $this->assertSame(0, $traffic['unique_visitors']);
                $this->assertSame(0, $traffic['page_views']);
                $this->assertTrue($traffic['no_data']);

                $activity = $service->userActivity($range);
                $this->assertSame(0, $activity['registrations']);
                $this->assertSame(0, $activity['logins']);
                $this->assertSame(0, $activity['cart_adds']);
                $this->assertTrue($activity['no_data']);

                $conversion = $service->conversion($range);
                $this->assertSame(0, $conversion['cart_visits']);
                $this->assertSame(0, $conversion['orders_placed']);
                $this->assertTrue($conversion['no_data']);
            });
    }
}
