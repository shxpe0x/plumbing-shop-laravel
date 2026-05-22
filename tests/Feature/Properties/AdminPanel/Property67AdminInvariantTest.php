<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 67: Пользователи — инвариант наличия Administrator
// Validates: Requirements 18.4, 18.7

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use App\Modules\Auth\Services\RoleService;
use DomainException;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property67AdminInvariantTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_invariant_at_least_one_active_admin_holds_after_role_changes(): void
    {
        $service = new RoleService();

        $this
            ->forAll(Generator\choose(1, 5))
            ->then(function (int $admins) use ($service): void {
                User::query()->delete();
                $createdAdmins = [];
                for ($i = 0; $i < $admins; $i++) {
                    $createdAdmins[] = User::factory()->administrator()->create();
                }

                // Снимаем роль у всех, кроме последнего.
                $remaining = $admins;
                foreach ($createdAdmins as $u) {
                    if ($remaining === 1) {
                        try {
                            $service->assignRole($u, User::ROLE_CUSTOMER);
                            $this->fail('Снят последний админ');
                        } catch (DomainException) {
                            $this->assertTrue(true);
                        }
                    } else {
                        $service->assignRole($u, User::ROLE_CUSTOMER);
                        $remaining--;
                    }
                }

                $this->assertGreaterThanOrEqual(
                    1,
                    User::query()->where('role', User::ROLE_ADMINISTRATOR)
                        ->where('status', User::STATUS_ACTIVE)->count(),
                );
            });
    }
}
