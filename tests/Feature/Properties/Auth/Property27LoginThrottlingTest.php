<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 27: Троттлинг входа
// Validates: Requirements 7.10, 20.9

namespace Tests\Feature\Properties\Auth;

use App\Modules\Auth\Models\LoginAttempt;
use App\Modules\Auth\Services\LoginThrottler;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property27LoginThrottlingTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_after_5_failures_in_15min_window_login_is_blocked(): void
    {
        $throttler = new LoginThrottler();

        $this
            ->forAll(Generator\choose(0, 4), Generator\choose(5, 8))
            ->then(function (int $belowFailures, int $atOrAboveFailures) use ($throttler): void {
                // Уникальный ip+email на итерацию, чтобы Eris-трассы не сталкивались.
                $ip = '10.0.'.random_int(0, 255).'.'.random_int(0, 255);
                $email = 'user-'.random_int(1, 999999).'@example.com';

                // Сценарий 1: меньше 5 неудач — не блокируется.
                LoginAttempt::query()->where('ip', $ip)->delete();
                for ($i = 0; $i < $belowFailures; $i++) {
                    LoginAttempt::create([
                        'ip'          => $ip,
                        'email'       => $email,
                        'success'     => false,
                        'attempted_at'=> now(),
                    ]);
                }
                $this->assertFalse(
                    $throttler->tooManyAttempts($ip, $email),
                    "Блок при $belowFailures (< 5) неудачах — не должно быть"
                );

                // Сценарий 2: ≥5 неудач — блок.
                LoginAttempt::query()->where('ip', $ip)->delete();
                for ($i = 0; $i < $atOrAboveFailures; $i++) {
                    LoginAttempt::create([
                        'ip'          => $ip,
                        'email'       => $email,
                        'success'     => false,
                        'attempted_at'=> now(),
                    ]);
                }
                $this->assertTrue(
                    $throttler->tooManyAttempts($ip, $email),
                    "Нет блока при $atOrAboveFailures (≥ 5) неудачах"
                );
            });
    }
}
