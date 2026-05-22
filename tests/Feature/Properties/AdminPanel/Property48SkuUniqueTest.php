<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 48: Каталог-админ — уникальность артикула
// Validates: Requirements 13.6

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property48SkuUniqueTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_duplicate_sku_in_catalog_is_rejected(): void
    {
        $admin = User::factory()->administrator()->create();
        $category = Category::factory()->create();

        $this
            ->forAll(Generator\choose(1, 999_999))
            ->then(function (int $seed) use ($admin, $category): void {
                $sku = 'PBT-'.$seed;
                Product::query()->where('sku', $sku)->delete();
                Product::factory()->create(['sku' => $sku]);

                $resp = $this->actingAs($admin)
                    ->from(route('admin.products.create'))
                    ->post(route('admin.products.store'), [
                        'name' => 'Conflict',
                        'sku'  => $sku,
                        'brand' => 'Test',
                        'price' => '100.00',
                        'stock' => 5,
                        'category_id' => $category->id,
                    ]);

                $errors = session('errors')?->getBag('default')?->toArray() ?? [];
                $this->assertNotEmpty($errors['sku'] ?? null,
                    "Дубликат sku ({$sku}) принят без ошибки");
                $this->assertSame(1, Product::query()->where('sku', $sku)->count(),
                    "В БД появилась вторая запись с sku {$sku}");
            });
    }
}
