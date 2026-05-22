<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 71: Безопасность — хранение пароля
// Validates: Requirements 20.1

namespace Tests\Feature\Properties\Auth;

use App\Models\User;
use App\Modules\Auth\Services\AuthService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property71PasswordHashTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_password_is_stored_as_bcrypt_hash_not_plaintext(): void
    {
        $auth = new AuthService();

        $this
            ->forAll(Generator\elements([
                'Pa55word!',
                'Letme1n!!',
                'Тестпарол1',
                'Z9z9z9z9',
            ]))
            ->then(function (string $password) use ($auth): void {
                $email = 'hash-'.bin2hex(random_bytes(4)).'@example.com';
                $user = $auth->register([
                    'email'     => $email,
                    'password'  => $password,
                    'full_name' => 'Test User',
                    'phone'     => '+71234567890',
                ]);

                /** @var User $fresh */
                $fresh = User::query()->find($user->id);
                $hash = (string) $fresh->password;

                $this->assertNotSame($password, $hash, 'Пароль сохранён в открытом виде');
                $this->assertNotEmpty($hash);
                $this->assertMatchesRegularExpression('/^\$(2[ayb]|argon2(id|i))\$/', $hash,
                    'Хеш не bcrypt и не argon2');
                $this->assertTrue(password_verify($password, $hash));
            });
    }
}
