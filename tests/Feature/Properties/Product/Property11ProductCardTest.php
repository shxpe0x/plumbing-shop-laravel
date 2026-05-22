<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 11: Карточка товара — полнота отображения
// Validates: Requirements 4.1

namespace Tests\Feature\Properties\Product;

use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property11ProductCardTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_product_card_renders_all_required_fields(): void
    {
        $this
            ->forAll(
                Generator\choose(1, 999_999),
                Generator\choose(0, 100),
            )
            ->then(function (int $priceCents, int $stock): void {
                $product = Product::factory()->create([
                    'is_published' => true,
                    'stock'        => $stock,
                    'price'        => number_format($priceCents / 100, 2, '.', ''),
                ]);

                $resp = $this->get('/product/'.$product->slug);
                $resp->assertStatus(200);
                $resp->assertSeeText($product->name);
                $resp->assertSeeText($product->sku);
                $resp->assertSeeText($product->brand);
            });
    }
}
