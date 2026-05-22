<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 63: Аналитика — валидация диапазона
// Validates: Requirements 17.6, 17.7

namespace Tests\Feature\Properties\Analytics;

use App\Modules\Analytics\Services\DateRange;
use Carbon\Carbon;
use Eris\Generator;
use Eris\TestTrait;
use InvalidArgumentException;
use Tests\TestCase;

final class Property63DateRangeValidationTest extends TestCase
{
    use TestTrait;

    public function test_invalid_ranges_throw_validation_exception(): void
    {
        $today = Carbon::today();

        $this
            ->forAll(
                Generator\elements(['from_after_to', 'from_in_future', 'to_in_future', 'too_long']),
            )
            ->then(function (string $kind) use ($today): void {
                try {
                    match ($kind) {
                        'from_after_to' => new DateRange($today->copy()->subDay(), $today->copy()->subDays(5)),
                        'from_in_future' => new DateRange($today->copy()->addDays(1), $today->copy()->addDays(2)),
                        'to_in_future'   => new DateRange($today->copy()->subDay(), $today->copy()->addDays(1)),
                        'too_long'       => new DateRange($today->copy()->subDays(400), $today->copy()->subDay()),
                    };
                    $this->fail("ожидалась InvalidArgumentException для {$kind}");
                } catch (InvalidArgumentException) {
                    $this->assertTrue(true);
                }
            });
    }

    public function test_valid_range_within_365_days_passes(): void
    {
        $today = Carbon::today();
        $this
            ->forAll(Generator\choose(0, 365))
            ->then(function (int $days) use ($today): void {
                $range = new DateRange(
                    $today->copy()->subDays($days),
                    $today,
                );
                $this->assertLessThanOrEqual(DateRange::MAX_DAYS, $range->durationDays());
            });
    }
}
