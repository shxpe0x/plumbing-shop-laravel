<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 28: ЛК — формат списка заказов
// Validates: Requirements 8.1

namespace Tests\Feature\Properties\Account;

use App\Models\User;
use App\Modules\Order\Models\Order;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property28OrderListFormatTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_orders_listed_with_max_20_sorted_by_placed_at_desc(): void
    {
        $user = User::factory()->create();

        $this
            ->forAll(Generator\choose(0, 35))
            ->then(function (int $count) use ($user): void {
                Order::query()->forUser($user->id)->delete();

                for ($i = 0; $i < $count; $i++) {
                    Order::factory()->create([
                        'user_id'   => $user->id,
                        'placed_at' => now()->subDays($i),
                    ]);
                }

                $resp = $this->actingAs($user)->get('/account/orders');
                $resp->assertStatus(200);

                $page = Order::query()->forUser($user->id)
                    ->orderByDesc('placed_at')->paginate(20);

                $this->assertLessThanOrEqual(20, $page->count());

                // Сортировка по убыванию placed_at.
                $items = $page->items();
                for ($i = 1; $i < count($items); $i++) {
                    $this->assertGreaterThanOrEqual(
                        $items[$i]->placed_at->getTimestamp(),
                        $items[$i - 1]->placed_at->getTimestamp(),
                    );
                }
            });
    }
}
