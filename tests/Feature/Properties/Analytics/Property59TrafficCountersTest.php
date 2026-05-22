<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 59: Аналитика — корректность счётчиков посещаемости
// Validates: Requirements 17.2

namespace Tests\Feature\Properties\Analytics;

use App\Modules\Analytics\Models\PageView;
use App\Modules\Analytics\Services\AnalyticsService;
use App\Modules\Analytics\Services\DateRange;
use Carbon\Carbon;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class Property59TrafficCountersTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_unique_visitors_equals_distinct_session_id_and_page_views_count_events(): void
    {
        $service = new AnalyticsService();

        $this
            ->forAll(
                Generator\choose(1, 5),  // sessions
                Generator\choose(1, 5),  // events per session
            )
            ->then(function (int $sessions, int $perSession) use ($service): void {
                Cache::flush();
                PageView::query()->delete();

                $today = Carbon::today();
                for ($s = 0; $s < $sessions; $s++) {
                    $sid = 'session-'.$s.'-'.uniqid();
                    for ($e = 0; $e < $perSession; $e++) {
                        PageView::create([
                            'path'      => '/some',
                            'user_id'   => null,
                            'ip_hash'   => 'x',
                            'session_id'=> $sid,
                            'viewed_at' => $today->copy()->addMinutes($e),
                        ]);
                    }
                }

                $range = new DateRange($today->copy()->subDay(), $today);
                $report = $service->traffic($range);

                $this->assertSame($sessions, $report['unique_visitors']);
                $this->assertSame($sessions * $perSession, $report['page_views']);
                $this->assertFalse($report['no_data']);
            });
    }
}
