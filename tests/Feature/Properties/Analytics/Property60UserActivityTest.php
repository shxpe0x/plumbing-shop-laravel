<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 60: Аналитика — корректность активности
// Validates: Requirements 17.3

namespace Tests\Feature\Properties\Analytics;

use App\Models\User;
use App\Modules\Analytics\Services\AnalyticsService;
use App\Modules\Analytics\Services\DateRange;
use App\Modules\Auth\Models\LoginAttempt;
use Carbon\Carbon;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class Property60UserActivityTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_activity_counters_match_event_counts(): void
    {
        $service = new AnalyticsService();

        $this
            ->forAll(
                Generator\choose(0, 4),
                Generator\choose(0, 4),
            )
            ->then(function (int $regCount, int $loginCount) use ($service): void {
                Cache::flush();
                User::query()->delete();
                LoginAttempt::query()->delete();

                $today = Carbon::today();
                for ($i = 0; $i < $regCount; $i++) {
                    User::factory()->create(['created_at' => $today->copy()->addHours($i)]);
                }
                for ($i = 0; $i < $loginCount; $i++) {
                    LoginAttempt::create([
                        'ip'           => '127.0.0.1',
                        'email'        => "u{$i}@e.example",
                        'success'      => true,
                        'attempted_at' => $today->copy()->addHours($i),
                    ]);
                }

                $range = new DateRange($today->copy()->subDay(), $today);
                $report = $service->userActivity($range);

                $this->assertSame($regCount, $report['registrations']);
                $this->assertSame($loginCount, $report['logins']);
            });
    }
}
