<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 14: Корзина — согласованность сумм
// Validates: Requirements 4.3, 5.1, 5.2, 5.4

namespace Tests\Feature\Properties\Cart;

use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property14SumConsistencyTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_total_equals_sum_of_qty_times_unit_price_after_operations(): void
    {
        $service = $this->app->make(CartService::class);

        $product = Product::factory()->create([
            'stock'        => 99,
            'is_published' => true,
            'price'        => '199.99',
        ]);
        $product2 = Product::factory()->create([
            'stock'        => 99,
            'is_published' => true,
            'price'        => '50.00',
        ]);

        $this
            ->forAll(
                Generator\choose(1, 30),
                Generator\choose(1, 30),
                Generator\elements(['add', 'update', 'remove']),
            )
            ->then(function (int $q1, int $q2, string $op) use ($service, $product, $product2): void {
                $service->clear();

                $service->add($product->id, $q1);
                $service->add($product2->id, $q2);

                $cart = $service->get()->fresh('items');
                $items = $cart->items;

                if ($op === 'remove' && $items->isNotEmpty()) {
                    $service->remove((int) $items->first()->id);
                } elseif ($op === 'update' && $items->isNotEmpty()) {
                    $service->updateQty((int) $items->first()->id, max(1, intdiv($q1, 2)));
                }

                // Пересчёт инварианта total = Σ qty * unit_price.
                $cart = $service->get()->fresh('items');
                $expected = '0.00';
                foreach ($cart->items as $it) {
                    $expected = bcadd($expected, bcmul((string) $it->qty, (string) $it->unit_price_snapshot, 2), 2);
                }

                $actual = $cart->subtotal();
                $this->assertSame($expected, $actual);
            });
    }
}
