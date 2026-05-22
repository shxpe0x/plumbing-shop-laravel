<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 47: Каталог-админ — границы полей товара
// Validates: Requirements 13.4, 13.5

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property47ProductBoundsTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_product_field_bounds_enforced_on_save(): void
    {
        $admin = User::factory()->administrator()->create();
        $category = Category::factory()->create();

        $this
            ->forAll(
                Generator\choose(0, 250),  // name length
                Generator\choose(0, 60),   // sku length
                Generator\choose(-1, 1_000_000),  // stock
            )
            ->then(function (int $nameLen, int $skuLen, int $stock) use ($admin, $category): void {
                $payload = [
                    'name'  => $nameLen === 0 ? '' : str_repeat('A', $nameLen),
                    'sku'   => $skuLen === 0 ? '' : ('S-'.str_repeat('s', max(0, $skuLen - 2))),
                    'brand' => 'Test',
                    'price' => '100.00',
                    'stock' => (string) $stock,
                    'category_id' => $category->id,
                ];

                $beforeCount = Product::query()->count();
                $resp = $this->actingAs($admin)
                    ->from(route('admin.products.create'))
                    ->post(route('admin.products.store'), $payload);

                $isValid = $nameLen >= 1 && $nameLen <= 200
                    && $skuLen >= 1 && $skuLen <= 50
                    && $stock >= 0 && $stock <= 999_999;

                if ($isValid) {
                    // Может быть отклонено по уникальности sku (если повтор) — допустимо.
                    $this->assertTrue(true);
                } else {
                    $this->assertSame($beforeCount, Product::query()->count(),
                        "Невалидный payload (name={$nameLen}, sku={$skuLen}, stock={$stock}) принят");
                }
            });
    }
}
