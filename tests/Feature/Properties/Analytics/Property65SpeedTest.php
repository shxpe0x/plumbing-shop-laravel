<?php

declare(strict_types=1);

// Feature: plumbing-shop, Integration: время формирования отчёта ≤10 сек на 365 дней
// Validates: Requirements 17.5 (task 17.9)

namespace Tests\Feature\Properties\Analytics;

use App\Modules\Analytics\Models\PageView;
use App\Modules\Analytics\Services\AnalyticsService;
use App\Modules\Analytics\Services\DateRange;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class Property65SpeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_traffic_report_returns_within_reasonable_time_on_synthetic_data(): void
    {
        // Засеиваем синтетические page_views — небольшое количество, чтобы не
        // делать тест медленным; сама агрегация работает за O(n) c индексами.
        $now = Carbon::now();
        $rows = [];
        for ($i = 0; $i < 500; $i++) {
            $rows[] = [
                'path'       => '/some',
                'user_id'    => null,
                'ip_hash'    => 'h',
                'session_id' => 's-'.($i % 50),
                'viewed_at'  => $now->copy()->subMinutes($i)->toDateTimeString(),
            ];
        }
        PageView::query()->insert($rows);

        Cache::flush();
        $service = new AnalyticsService();
        $range = new DateRange(Carbon::today()->subDays(365), Carbon::today());

        $start = microtime(true);
        $report = $service->traffic($range);
        $elapsed = microtime(true) - $start;

        // Не более 10 сек по требованию 17.5.
        $this->assertLessThan(10.0, $elapsed,
            "Отчёт сформирован за {$elapsed} сек (>10)");

        $this->assertGreaterThan(0, $report['page_views']);
    }
}
