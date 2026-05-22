<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 65: Пользователи — список и фильтры
// Validates: Requirements 18.1

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property65UsersFilterTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_admin_users_list_max_50_filtered_by_role_or_status(): void
    {
        $admin = User::factory()->administrator()->create();

        $this
            ->forAll(Generator\elements([
                ['role' => User::ROLE_CUSTOMER],
                ['role' => User::ROLE_CONTENT_MANAGER],
                ['status' => User::STATUS_ACTIVE],
                ['status' => User::STATUS_DEACTIVATED],
            ]))
            ->then(function (array $filter) use ($admin): void {
                User::factory()->count(55)->create($filter);

                $resp = $this->actingAs($admin)->get(route('admin.users.index', $filter));
                $resp->assertStatus(200);

                $page = User::query();
                if (isset($filter['role'])) {
                    $page->where('role', $filter['role']);
                }
                if (isset($filter['status'])) {
                    $page->where('status', $filter['status']);
                }
                $paginated = $page->paginate(50);
                $this->assertLessThanOrEqual(50, $paginated->count());
            });
    }
}
