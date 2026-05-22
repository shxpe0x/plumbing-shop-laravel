<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 23: Регистрация — уникальность email
// Validates: Requirements 7.4

namespace Tests\Feature\Properties\Auth;

use App\Models\User;
use App\Modules\Auth\Services\AuthService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Throwable;

final class Property23EmailUniqueTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_duplicate_registration_is_rejected_and_only_one_user_remains(): void
    {
        $auth = new AuthService();

        $this
            ->forAll(Generator\choose(1, 99999))
            ->then(function (int $seed) use ($auth): void {
                $email = "user{$seed}@plumbing.test";

                // Если есть от прошлой итерации — чистим.
                User::query()->where('email', $email)->delete();

                $auth->register([
                    'email'     => $email,
                    'password'  => 'Pa55word',
                    'full_name' => 'Test User',
                    'phone'     => '+71234567890',
                ]);

                // Повторная регистрация — UNIQUE-индекс отбрасывает.
                $thrown = false;
                try {
                    $auth->register([
                        'email'     => $email,
                        'password'  => 'Pa55word',
                        'full_name' => 'Test User',
                        'phone'     => '+71234567890',
                    ]);
                } catch (Throwable $e) {
                    $thrown = true;
                }

                $this->assertTrue($thrown, 'Дубликат email не отклонён');
                $this->assertSame(1, User::query()->where('email', $email)->count());
            });
    }
}
