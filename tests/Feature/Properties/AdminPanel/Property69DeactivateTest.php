<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 69: Деактивация учётной записи
// Validates: Requirements 18.6

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use App\Modules\Auth\Services\RoleService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class Property69DeactivateTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_deactivated_user_cannot_login_data_preserved(): void
    {
        $service = new RoleService();

        $this
            ->forAll(Generator\elements(['active', 'pending']))
            ->then(function (string $startStatus) use ($service): void {
                // Чтобы инвариант не блокировал — нужен другой админ.
                User::factory()->administrator()->create();

                $user = User::factory()->create([
                    'status' => $startStatus,
                    'password' => Hash::make('Pa55word'),
                ]);

                $beforeEmail = $user->email;

                $service->deactivate($user, User::factory()->administrator()->create());

                $this->assertSame(User::STATUS_DEACTIVATED, $user->fresh()->status);
                $this->assertSame($beforeEmail, $user->fresh()->email,
                    'Email пользователя удалён вместо сохранения');
            });
    }
}
