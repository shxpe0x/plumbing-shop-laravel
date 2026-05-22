<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Modules\Auth\Models\LoginAttempt;
use App\Modules\Auth\Services\LoginThrottler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Unit/feature tests for LoginThrottler — Requirements 7.10 and 20.9.
 *
 * The two parallel limits are tested independently so that we can be sure
 * each one alone triggers a block (the implementation applies the strictest
 * of the two).
 */
final class LoginThrottlerTest extends TestCase
{
    use RefreshDatabase;

    private const IP = '203.0.113.7';

    private const EMAIL = 'attacker@example.com';

    private LoginThrottler $throttler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->throttler = new LoginThrottler;

        // Make sure no leftover counter from another test interferes.
        RateLimiter::clear($this->throttler->cacheKey(self::IP));
    }

    public function test_below_limit_is_not_blocked(): void
    {
        // 4 fresh failures — under both thresholds (5/10min, 5/15min).
        $this->seedFailures(count: 4, minutesAgo: 1);
        for ($i = 0; $i < 4; $i++) {
            $this->throttler->recordAttempt(self::IP, self::EMAIL, success: false);
        }

        $this->assertFalse($this->throttler->tooManyAttempts(self::IP, self::EMAIL));
        $this->assertSame(0, $this->throttler->secondsUntilUnblock(self::IP, self::EMAIL));
    }

    public function test_five_attempts_in_10_minutes_blocks_via_rate_limiter(): void
    {
        // Hit the RateLimiter 5 times — that alone triggers the 7.10 limit
        // even with zero rows in `login_attempts`.
        for ($i = 0; $i < LoginThrottler::MAX_ATTEMPTS_10MIN; $i++) {
            $this->throttler->recordAttempt(self::IP, self::EMAIL, success: false);
        }

        $this->assertTrue(
            $this->throttler->tooManyAttempts(self::IP, self::EMAIL),
            '5 attempts in 10 min must trigger Requirement 7.10 block.'
        );
        $this->assertGreaterThan(0, $this->throttler->secondsUntilUnblock(self::IP, self::EMAIL));
    }

    public function test_five_failures_in_15_minutes_blocks_via_db_window(): void
    {
        // Seed 5 DB failures spanning the 15-minute window (some > 10 min old)
        // WITHOUT hitting the RateLimiter — proves the 20.9 limit is enforced
        // independently from the 10-min limit.
        $this->seedFailures(count: 5, minutesAgo: 14, spreadMinutes: 3);

        $this->assertTrue(
            $this->throttler->tooManyAttempts(self::IP, self::EMAIL),
            '5 failures in 15 min must trigger Requirement 20.9 block.'
        );
        $this->assertGreaterThan(0, $this->throttler->secondsUntilUnblock(self::IP, self::EMAIL));
    }

    public function test_failures_older_than_15_minutes_do_not_count(): void
    {
        // 5 failures > 15 min old — outside the 20.9 window, must not block.
        $this->seedFailures(count: 5, minutesAgo: 30);

        $this->assertFalse(
            $this->throttler->tooManyAttempts(self::IP, self::EMAIL),
            'Failures older than 15 minutes must roll out of the 20.9 window.'
        );
        $this->assertSame(0, $this->throttler->secondsUntilUnblock(self::IP, self::EMAIL));
    }

    public function test_successful_attempts_are_not_counted_for_15min_failure_limit(): void
    {
        // 4 failures + 10 successes in the 15-min window ⇒ only 4 failures count.
        $this->seedAttempts(failures: 4, successes: 10, minutesAgo: 5);

        $this->assertFalse(
            $this->throttler->tooManyAttempts(self::IP, self::EMAIL),
            'Successful attempts must not count toward the 20.9 failure limit.'
        );
    }

    public function test_15min_window_is_scoped_to_email(): void
    {
        // 5 failures from the same IP but a DIFFERENT email — must not block
        // a legitimate user who just typed a wrong email once.
        $this->seedFailures(count: 5, minutesAgo: 1, email: 'someone-else@example.com');

        $this->assertFalse(
            $this->throttler->tooManyAttempts(self::IP, self::EMAIL),
            'The 15-minute failure window scopes by (ip, email) pair.'
        );
    }

    public function test_reset_clears_the_10min_counter(): void
    {
        for ($i = 0; $i < LoginThrottler::MAX_ATTEMPTS_10MIN; $i++) {
            $this->throttler->recordAttempt(self::IP, self::EMAIL, success: false);
        }
        $this->assertTrue($this->throttler->tooManyAttempts(self::IP, self::EMAIL));

        $this->throttler->reset(self::IP, self::EMAIL);

        // After reset only the empty DB counter remains — not blocked.
        $this->assertFalse($this->throttler->tooManyAttempts(self::IP, self::EMAIL));
    }

    public function test_seconds_until_unblock_takes_strictest_of_both_limits(): void
    {
        // Trigger BOTH limits.
        // - RateLimiter is hit 5x ⇒ ~600s remaining (10 min decay).
        // - DB has 5 failures, oldest 14 min ago ⇒ ~60s remaining
        //   (unblock at oldest+15min, so 1 min from now).
        $this->seedFailures(count: 5, minutesAgo: 14);
        for ($i = 0; $i < LoginThrottler::MAX_ATTEMPTS_10MIN; $i++) {
            $this->throttler->recordAttempt(self::IP, self::EMAIL, success: false);
        }

        $seconds = $this->throttler->secondsUntilUnblock(self::IP, self::EMAIL);

        // Strictest = larger. RateLimiter ≈ 600s wins over DB ≈ 60s.
        $this->assertGreaterThan(120, $seconds, 'Strictest of the two limits must apply.');
    }

    // -----------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------

    /**
     * Seed `count` failed login_attempts rows for the given (ip, email),
     * the oldest at `minutesAgo` minutes ago, the rest spread `spreadMinutes`
     * minutes apart toward "now".
     */
    private function seedFailures(
        int $count,
        int $minutesAgo,
        int $spreadMinutes = 1,
        ?string $email = null,
    ): void {
        $now = Carbon::now();
        $email ??= self::EMAIL;

        for ($i = 0; $i < $count; $i++) {
            LoginAttempt::create([
                'ip' => self::IP,
                'email' => $email,
                'success' => false,
                'attempted_at' => $now->copy()->subMinutes($minutesAgo - $i * $spreadMinutes),
            ]);
        }
    }

    private function seedAttempts(int $failures, int $successes, int $minutesAgo): void
    {
        $now = Carbon::now();

        for ($i = 0; $i < $failures; $i++) {
            LoginAttempt::create([
                'ip' => self::IP,
                'email' => self::EMAIL,
                'success' => false,
                'attempted_at' => $now->copy()->subMinutes($minutesAgo),
            ]);
        }

        for ($i = 0; $i < $successes; $i++) {
            LoginAttempt::create([
                'ip' => self::IP,
                'email' => self::EMAIL,
                'success' => true,
                'attempted_at' => $now->copy()->subMinutes($minutesAgo),
            ]);
        }
    }
}
