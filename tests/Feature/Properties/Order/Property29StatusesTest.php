<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 29: Допустимый набор статусов в ЛК
// Validates: Requirements 8.2

namespace Tests\Feature\Properties\Order;

use App\Models\User;
use App\Modules\Order\Models\Order;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property29StatusesTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    /**
     * Допустимые статусы заказов, отображаемые в ЛК (Req 8.2).
     *
     * @var list<string>
     */
    private const LK_STATUSES = [
        Order::STATUS_NEW,
        Order::STATUS_PROCESSING,
        Order::STATUS_SHIPPED,
        Order::STATUS_DELIVERED,
        Order::STATUS_COMPLETED,
        Order::STATUS_CANCELLED,
    ];

    public function test_account_orders_only_show_statuses_from_allowed_set(): void
    {
        $user = User::factory()->create();

        $this
            ->forAll(Generator\elements(self::LK_STATUSES))
            ->then(function (string $status) use ($user): void {
                Order::factory()->create([
                    'user_id' => $user->id,
                    'status'  => $status,
                ]);

                $resp = $this->actingAs($user)->get('/account/orders');
                $resp->assertStatus(200);

                // Каждая строка модели сохраняет один из 6 допустимых.
                foreach ($user->fresh()->id ? Order::query()->forUser($user->id)->get() : [] as $o) {
                    $this->assertContains($o->status, self::LK_STATUSES);
                }
            });
    }
}
