<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Models\LoginAttempt;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Login throttling — combines two parallel limits per design.md:
 *   1) Requirement 7.10: ≤ 5 попыток / 10 мин с одного IP, иначе блок 15 мин.
 *      Реализуется через Laravel `RateLimiter` с ключом `login|{ip}` —
 *      каждый `recordAttempt()` инкрементирует счётчик, decay = 600 сек.
 *   2) Requirement 20.9: ≤ 5 неуспешных попыток / 15 мин с одного IP,
 *      иначе блок 15 мин. Считается напрямую запросом к таблице
 *      `login_attempts` (`->failed()->sinceMinutes(15)`), скоупится
 *      парой (ip, email), чтобы попытки одного клиента на общем IP
 *      не блокировали другого.
 *
 * Применяется наиболее строгое из двух ограничений: блокировка наступает,
 * как только сработал ЛЮБОЙ из лимитов; `secondsUntilUnblock()` возвращает
 * максимум остаточного времени.
 *
 * Запись строк `login_attempts` выполняет {@see AuthService::login()}; этот
 * сервис только обновляет 10-минутный счётчик `RateLimiter` и читает
 * состояние из обоих источников.
 */
class LoginThrottler
{
    /** Maximum attempts (success+fail) per 10-minute window — Requirement 7.10. */
    public const MAX_ATTEMPTS_10MIN = 5;

    /** 10-minute window length in seconds — `RateLimiter` decay. */
    public const WINDOW_10MIN_SECONDS = 600;

    /** Maximum FAILED attempts per 15-minute window — Requirement 20.9. */
    public const MAX_FAILURES_15MIN = 5;

    /** 15-minute window length in minutes — DB lookup. */
    public const WINDOW_15MIN_MINUTES = 15;

    /** Block duration in minutes when either limit is exceeded. */
    public const BLOCK_DURATION_MINUTES = 15;

    /**
     * Returns true if either of the two parallel limits is currently exceeded
     * for this IP (and ip+email pair for the 15-min failure count).
     *
     * Requirements: 7.10, 20.9.
     */
    public function tooManyAttempts(string $ip, string $email): bool
    {
        if ($this->tooManyAttemptsIn10MinWindow($ip)) {
            return true;
        }

        return $this->failedAttemptsInLast15Minutes($ip, $email) >= self::MAX_FAILURES_15MIN;
    }

    /**
     * Seconds until the IP/email pair is no longer blocked. Returns 0 if not blocked.
     *
     * Takes the **strictest** (largest) wait time across both limits.
     */
    public function secondsUntilUnblock(string $ip, string $email): int
    {
        $secondsFromRateLimiter = $this->tooManyAttemptsIn10MinWindow($ip)
            ? RateLimiter::availableIn($this->cacheKey($ip))
            : 0;

        $secondsFrom15MinWindow = $this->secondsUntilUnblockFrom15MinWindow($ip, $email);

        return max(0, $secondsFromRateLimiter, $secondsFrom15MinWindow);
    }

    /**
     * Increment the 10-minute `RateLimiter` counter. Called by the controller
     * after every login attempt (success or fail).
     *
     * The persistent `login_attempts` row is written by AuthService::login(),
     * not here, so this method does not touch the DB.
     */
    public function recordAttempt(string $ip, string $email, bool $success): void
    {
        RateLimiter::hit($this->cacheKey($ip), self::WINDOW_10MIN_SECONDS);
    }

    /**
     * Reset the 10-minute counter. Called after a successful login so a
     * legitimate user is not penalised for a prior typo on the same IP.
     */
    public function reset(string $ip, string $email): void
    {
        RateLimiter::clear($this->cacheKey($ip));
    }

    /**
     * Cache key for Laravel `RateLimiter` — keyed on IP only per design.md.
     */
    public function cacheKey(string $ip): string
    {
        return 'login|'.$ip;
    }

    private function tooManyAttemptsIn10MinWindow(string $ip): bool
    {
        return RateLimiter::tooManyAttempts($this->cacheKey($ip), self::MAX_ATTEMPTS_10MIN);
    }

    private function failedAttemptsInLast15Minutes(string $ip, string $email): int
    {
        return LoginAttempt::query()
            ->where('ip', $ip)
            ->where('email', $email)
            ->failed()
            ->sinceMinutes(self::WINDOW_15MIN_MINUTES)
            ->count();
    }

    /**
     * Compute remaining seconds for the 15-minute failure window.
     *
     * Block ends when fewer than 5 failures remain inside the rolling 15-minute
     * window — i.e. when the oldest of the last 5 failures rolls out. So:
     *   unblockAt = (5th-most-recent failure).attempted_at + 15 min
     *   secondsLeft = max(0, unblockAt - now)
     */
    private function secondsUntilUnblockFrom15MinWindow(string $ip, string $email): int
    {
        $recentFailures = LoginAttempt::query()
            ->where('ip', $ip)
            ->where('email', $email)
            ->failed()
            ->sinceMinutes(self::WINDOW_15MIN_MINUTES)
            ->orderByDesc('attempted_at')
            ->limit(self::MAX_FAILURES_15MIN)
            ->get();

        if ($recentFailures->count() < self::MAX_FAILURES_15MIN) {
            return 0;
        }

        /** @var Carbon $oldestOfRecent5 */
        $oldestOfRecent5 = $recentFailures->last()->attempted_at;
        $unblockAt = $oldestOfRecent5->copy()->addMinutes(self::WINDOW_15MIN_MINUTES);

        $now = Carbon::now();
        if ($unblockAt->lessThanOrEqualTo($now)) {
            return 0;
        }

        return (int) ceil($now->diffInSeconds($unblockAt, false));
    }
}
