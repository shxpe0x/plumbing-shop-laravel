<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Modules\Auth\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Покрывает middleware `role:...` (задача 2.2, Requirements 18.5, 18.6, 20.6).
 */
final class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Маршруты регистрируются в группе web, чтобы StartSession был активен —
        // middleware при деактивированном пользователе вызывает session()->invalidate().
        Route::middleware('web')->group(function (): void {
            // Маршрут /login регистрируется как именованный, чтобы проверка
            // intended URL и редиректа работала корректно.
            Route::get('/login', static fn () => 'login-page')->name('login');

            Route::middleware('role:administrator')
                ->get('/_test/admin-only', static fn () => 'admin-content');

            Route::middleware('role:administrator,content_manager')
                ->get('/_test/admin-or-cm', static fn () => 'admin-or-cm-content');
        });
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $response = $this->get('/_test/admin-only');

        $response->assertRedirect('/login');
    }

    public function test_unauthenticated_user_intended_url_is_preserved(): void
    {
        // redirect()->guest() сохраняет intended URL в сессии для возврата
        // после успешного входа (Req 20.6).
        $this->get('/_test/admin-only');

        $this->assertSame(
            url('/_test/admin-only'),
            session()->get('url.intended'),
        );
    }

    public function test_deactivated_user_is_logged_out_and_redirected_with_message(): void
    {
        $user = User::factory()->administrator()->create([
            'status' => User::STATUS_DEACTIVATED,
        ]);

        $response = $this->actingAs($user)->get('/_test/admin-only');

        $response->assertRedirect('/login');
        $response->assertSessionHas('status', RoleMiddleware::MESSAGE_DEACTIVATED);

        // Сессия должна быть инвалидирована — пользователь больше не аутентифицирован.
        $this->assertGuest();
    }

    public function test_customer_accessing_admin_route_gets_403_page(): void
    {
        $customer = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($customer)->get('/_test/admin-only');

        $response->assertStatus(403);
        // Страница «Доступ запрещён» отрисовывается без раскрытия структуры
        // Admin_Panel (Req 18.5).
        $response->assertSee('Доступ запрещён', escape: false);
    }

    public function test_content_manager_cannot_access_admin_only_route(): void
    {
        $cm = User::factory()->contentManager()->create([
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($cm)->get('/_test/admin-only');

        $response->assertStatus(403);
    }

    public function test_administrator_passes_admin_only_route(): void
    {
        $admin = User::factory()->administrator()->create([
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($admin)->get('/_test/admin-only');

        $response->assertOk();
        $response->assertSeeText('admin-content');
    }

    public function test_content_manager_passes_combined_admin_or_cm_route(): void
    {
        $cm = User::factory()->contentManager()->create([
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($cm)->get('/_test/admin-or-cm');

        $response->assertOk();
        $response->assertSeeText('admin-or-cm-content');
    }

    public function test_administrator_passes_combined_admin_or_cm_route(): void
    {
        $admin = User::factory()->administrator()->create([
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($admin)->get('/_test/admin-or-cm');

        $response->assertOk();
    }

    public function test_customer_blocked_from_combined_admin_or_cm_route(): void
    {
        $customer = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->actingAs($customer)->get('/_test/admin-or-cm');

        $response->assertStatus(403);
    }
}
