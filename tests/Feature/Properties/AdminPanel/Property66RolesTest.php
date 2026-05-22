<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 66: Пользователи — ровно одна роль из трёх
// Validates: Requirements 18.2, 18.3

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use App\Modules\Auth\Services\RoleService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property66RolesTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_assignable_role_set_is_exactly_three(): void
    {
        $service = new RoleService();
        // Гарантируем минимум одного активного admin для инварианта.
        User::factory()->administrator()->create();

        $this
            ->forAll(Generator\elements([
                User::ROLE_CUSTOMER,
                User::ROLE_CONTENT_MANAGER,
                User::ROLE_ADMINISTRATOR,
                'super',
                'unknown',
                '',
            ]))
            ->then(function (string $role) use ($service): void {
                $user = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

                if (in_array($role, RoleService::ALLOWED_ROLES, true)) {
                    $service->assignRole($user, $role);
                    $this->assertSame($role, $user->fresh()->role);
                } else {
                    try {
                        $service->assignRole($user, $role);
                        $this->fail("Принята недопустимая роль {$role}");
                    } catch (\DomainException) {
                        $this->assertTrue(true);
                    }
                }
            });
    }
}
