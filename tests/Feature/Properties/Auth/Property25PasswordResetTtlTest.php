<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 25: Восстановление пароля — TTL и одноразовость
// Validates: Requirements 7.8, 7.9

namespace Tests\Feature\Properties\Auth;

use App\Models\User;
use App\Modules\Auth\Models\AuthToken;
use App\Modules\Auth\Services\AuthService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property25PasswordResetTtlTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_password_reset_token_ttl_and_one_shot(): void
    {
        $auth = new AuthService();

        $this
            ->forAll(Generator\choose(1, 200))
            ->then(function (int $minutes) use ($auth): void {
                $user = User::factory()->create();

                // Сценарий «выдан минут назад»: expires_at = now() + (60 - minutes).
                // shouldSucceed только если минут < 60 (строгое > now()).
                $token = AuthToken::create([
                    'user_id'    => $user->id,
                    'kind'       => AuthToken::KIND_PASSWORD_RESET,
                    'token'      => bin2hex(random_bytes(16)),
                    'expires_at' => now()->addMinutes(60 - $minutes),
                ]);

                $shouldSucceed = $minutes < 60;
                $result = $auth->resetPassword($token->token, 'NewPa55word!');
                $this->assertSame($shouldSucceed, $result,
                    "minutes=$minutes: ожидалось ".($shouldSucceed?'true':'false'));

                if ($shouldSucceed) {
                    // Токен одноразовый: повторный вызов всегда false.
                    $this->assertFalse($auth->resetPassword($token->token, 'OtherPa55!'),
                        'токен использован, но прошёл повторно');
                }
            });
    }
}
