<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 24: Подтверждение email — TTL и одноразовость
// Validates: Requirements 7.5, 7.9

namespace Tests\Feature\Properties\Auth;

use App\Models\User;
use App\Modules\Auth\Models\AuthToken;
use App\Modules\Auth\Services\AuthService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class Property24EmailTokenTtlTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_expired_or_used_email_tokens_are_rejected(): void
    {
        $auth = new AuthService();

        $this
            ->forAll(Generator\elements(['expired', 'used', 'valid', 'unknown']))
            ->then(function (string $scenario) use ($auth): void {
                $user = User::factory()->create([
                    'email' => 'verify-'.uniqid().'@example.com',
                    'password' => Hash::make('Pa55word'),
                    'status' => User::STATUS_PENDING,
                ]);

                $token = AuthToken::create([
                    'user_id'    => $user->id,
                    'kind'       => AuthToken::KIND_EMAIL_VERIFY,
                    'token'      => bin2hex(random_bytes(16)),
                    'expires_at' => now()->addMinutes(30),
                ]);

                if ($scenario === 'expired') {
                    $token->expires_at = now()->subMinute();
                    $token->save();
                    $this->assertFalse($auth->confirmEmail($token->token), 'expired token принят');
                } elseif ($scenario === 'used') {
                    $token->used_at = now();
                    $token->save();
                    $this->assertFalse($auth->confirmEmail($token->token), 'used token принят');
                } elseif ($scenario === 'unknown') {
                    $this->assertFalse($auth->confirmEmail('not-existing-token'), 'unknown token принят');
                } else {
                    $this->assertTrue($auth->confirmEmail($token->token), 'valid token не принят');
                    $this->assertSame(User::STATUS_ACTIVE, $user->fresh()->status);
                    // Повторное подтверждение того же токена — уже used, отказ.
                    $this->assertFalse($auth->confirmEmail($token->token), 'token не одноразовый');
                }
            });
    }
}
