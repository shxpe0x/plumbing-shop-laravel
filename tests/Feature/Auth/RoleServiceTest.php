<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Modules\Auth\Services\RoleService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Покрывает RoleService — управление ролями и статусом активности
 * (задача 2.2, Requirements 18.2, 18.3, 18.4, 18.6, 18.7).
 */
final class RoleServiceTest extends TestCase
{
    use RefreshDatabase;

    private RoleService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new RoleService();
    }

    public function test_promotes_customer_to_administrator(): void
    {
        // Нужен ещё один admin, чтобы инвариант оставался выполнимым после смены.
        User::factory()->administrator()->create();

        $user = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->service->assignRole($user, User::ROLE_ADMINISTRATOR);

        $this->assertSame(User::ROLE_ADMINISTRATOR, $user->fresh()->role);
    }

    public function test_demotes_admin_when_another_active_admin_exists(): void
    {
        User::factory()->administrator()->create();

        $user = User::factory()->administrator()->create([
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->service->assignRole($user, User::ROLE_CUSTOMER);

        $this->assertSame(User::ROLE_CUSTOMER, $user->fresh()->role);
    }

    public function test_cannot_remove_last_active_administrator_role(): void
    {
        $user = User::factory()->administrator()->create([
            'status' => User::STATUS_ACTIVE,
        ]);

        try {
            $this->service->assignRole($user, User::ROLE_CUSTOMER);
            $this->fail('Ожидался DomainException — снятие роли у последнего админа.');
        } catch (DomainException) {
            // OK
        }

        // Состояние записи не изменилось — атомарность операции (Req 18.4).
        $this->assertSame(User::ROLE_ADMINISTRATOR, $user->fresh()->role);
        $this->assertSame(User::STATUS_ACTIVE, $user->fresh()->status);
    }

    public function test_inactive_administrator_does_not_count_toward_invariant(): void
    {
        // Деактивированный админ — не считается «активным», поэтому снять
        // роль у активного админа нельзя, даже если в БД есть другой запись
        // с ролью Administrator, но в статусе deactivated.
        User::factory()->administrator()->create([
            'status' => User::STATUS_DEACTIVATED,
        ]);

        $user = User::factory()->administrator()->create([
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->expectException(DomainException::class);

        $this->service->assignRole($user, User::ROLE_CONTENT_MANAGER);
    }

    public function test_assign_unknown_role_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->expectException(DomainException::class);

        $this->service->assignRole($user, 'super_admin');
    }

    public function test_assigning_same_role_is_idempotent_noop(): void
    {
        // Один-единственный admin: повторное назначение той же роли НЕ должно
        // ронять инвариант, потому что число активных админов не изменяется.
        $user = User::factory()->administrator()->create([
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->service->assignRole($user, User::ROLE_ADMINISTRATOR);

        $this->assertSame(User::ROLE_ADMINISTRATOR, $user->fresh()->role);
    }

    public function test_deactivate_marks_user_as_deactivated(): void
    {
        // Нужен второй admin, чтобы инвариант сохранился.
        User::factory()->administrator()->create();

        $user = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $admin = User::factory()->administrator()->create();

        $this->service->deactivate($user, $admin);

        $this->assertSame(User::STATUS_DEACTIVATED, $user->fresh()->status);
        // Данные пользователя не удалены (Req 18.6).
        $this->assertNotNull($user->fresh()->email);
    }

    public function test_cannot_deactivate_last_active_administrator(): void
    {
        $admin = User::factory()->administrator()->create([
            'status' => User::STATUS_ACTIVE,
        ]);

        // actor — другой пользователь (например, тоже Administrator), чтобы
        // не сработала проверка self-deactivation; нам нужен отказ строго
        // из-за инварианта 18.4/18.7 «остался бы 0 admin».
        $actor = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->expectException(DomainException::class);

        try {
            $this->service->deactivate($admin, $actor);
        } finally {
            // Состояние не изменилось.
            $this->assertSame(User::STATUS_ACTIVE, $admin->fresh()->status);
        }
    }

    public function test_cannot_deactivate_own_account(): void
    {
        // Дополнительный admin, чтобы исключить пересечение с инвариантом
        // «последний admin» — мы хотим именно проверку self-deactivation.
        User::factory()->administrator()->create();

        $admin = User::factory()->administrator()->create([
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->expectException(DomainException::class);

        try {
            $this->service->deactivate($admin, $admin);
        } finally {
            $this->assertSame(User::STATUS_ACTIVE, $admin->fresh()->status);
        }
    }

    public function test_activate_restores_active_status(): void
    {
        $user = User::factory()->create([
            'status' => User::STATUS_DEACTIVATED,
        ]);

        $this->service->activate($user);

        $this->assertSame(User::STATUS_ACTIVE, $user->fresh()->status);
    }

    public function test_ensure_at_least_one_active_admin_throws_when_none(): void
    {
        // В БД нет ни одного активного admin.
        User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->expectException(DomainException::class);

        $this->service->ensureAtLeastOneActiveAdmin();
    }

    public function test_ensure_at_least_one_active_admin_passes_when_exists(): void
    {
        User::factory()->administrator()->create([
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->service->ensureAtLeastOneActiveAdmin();

        // Утверждение, чтобы PHPUnit не помечал тест как risky.
        $this->assertTrue(true);
    }
}
