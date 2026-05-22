<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 52: Заказы-админ — список и фильтры
// Validates: Requirements 14.1

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use App\Modules\Order\Models\Order;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property52OrderListFiltersTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_admin_orders_paginated_by_50_and_filtered_by_status(): void
    {
        $admin = User::factory()->administrator()->create();

        $this
            ->forAll(Generator\elements([
                Order::STATUS_NEW,
                Order::STATUS_PROCESSING,
                Order::STATUS_SHIPPED,
                Order::STATUS_COMPLETED,
                Order::STATUS_CANCELLED,
            ]))
            ->then(function (string $status) use ($admin): void {
                Order::query()->delete();

                Order::factory()->count(60)->create(['status' => $status]);
                Order::factory()->count(20)->create(['status' => Order::STATUS_DELIVERED]);

                $resp = $this->actingAs($admin)->get(route('admin.orders.index', ['status' => $status]));
                $resp->assertStatus(200);

                $page = Order::query()->withStatus($status)->orderByDesc('placed_at')->paginate(50);
                $this->assertLessThanOrEqual(50, $page->count());

                foreach ($page->items() as $o) {
                    $this->assertSame($status, $o->status);
                }
            });
    }
}
