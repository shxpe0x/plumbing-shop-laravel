<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 68: Admin_Panel — закрыт без роли Administrator
// Validates: Requirements 18.5

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property68AdminAccessTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_admin_only_routes_return_403_for_non_administrator(): void
    {
        $this
            ->forAll(
                Generator\elements([User::ROLE_CUSTOMER, User::ROLE_CONTENT_MANAGER]),
                Generator\elements([
                    '/admin/products', '/admin/orders', '/admin/users',
                    '/admin/settings', '/admin/analytics',
                    '/admin/categories', '/admin/banners',
                    '/admin/promotions', '/admin/delivery-regions',
                ]),
            )
            ->then(function (string $role, string $url): void {
                $user = User::factory()->state(['role' => $role])->create();
                $resp = $this->actingAs($user)->get($url);

                $this->assertSame(403, $resp->getStatusCode(),
                    "Роль {$role}: {$url} вернул {$resp->getStatusCode()}, ожидался 403");
            });
    }
}
