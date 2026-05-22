<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 13: Корзина — инвариант диапазона количества
// Validates: Requirements 4.4, 5.3, 5.6

namespace Tests\Feature\Properties\Cart;

use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property13QtyRangeTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_qty_is_always_within_1_to_min_99_stock(): void
    {
        $service = $this->app->make(CartService::class);

        $this
            ->forAll(
                Generator\choose(1, 200),
                Generator\choose(1, 250),
            )
            ->then(function (int $stock, int $requestedQty) use ($service): void {
                $product = Product::factory()->create([
                    'stock'        => $stock,
                    'is_published' => true,
                ]);

                CartItem::query()->delete();

                $service->add($product->id, $requestedQty);
                $cart = $service->get()->fresh('items');
                $item = $cart->items->firstWhere('product_id', $product->id);

                $this->assertNotNull($item);
                $cap = min(CartService::MAX_QTY, $stock);
                $this->assertGreaterThanOrEqual(1, $item->qty);
                $this->assertLessThanOrEqual($cap, $item->qty);
                $this->assertSame(min($requestedQty, $cap), $item->qty);
            });
    }
}
