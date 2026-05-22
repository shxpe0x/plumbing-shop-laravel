<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 6: Каталог — корректность фильтров
// Validates: Requirements 3.3

namespace Tests\Feature\Properties\Catalog;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\CatalogQueryService;
use App\Modules\Catalog\Services\FilterSet;
use App\Modules\Catalog\Services\SortOption;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property 6 (design.md): для любого набора товаров и любого FilterSet
 * каждый возвращённый товар удовлетворяет всем выбранным фильтрам.
 */
final class Property06FiltersCorrectnessTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    private CatalogQueryService $service;
    private Category $category;

    /** @var list<string> */
    private const BRANDS = ['Grohe', 'Hansgrohe', 'Iddis', 'Lemark'];

    /** @var list<string> */
    private const MATERIALS = ['Латунь', 'Сталь', 'Керамика'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new CatalogQueryService();
        $this->category = Category::factory()->create();

        // Сидируем 30 товаров с разнообразными комбинациями (но конечный
        // алфавит — чтобы Eris-генератор мог попадать в существующие).
        foreach (range(1, 30) as $i) {
            Product::factory()
                ->inCategory($this->category)
                ->create([
                    'price'    => $i * 1000 + 99,
                    'brand'    => self::BRANDS[$i % count(self::BRANDS)],
                    'material' => self::MATERIALS[$i % count(self::MATERIALS)],
                ]);
        }
    }

    public function test_results_satisfy_all_chosen_filters(): void
    {
        $this
            ->forAll(
                Generator\choose(0, 50_000),
                Generator\choose(50_000, 200_000),
                Generator\elements(self::BRANDS),
                Generator\elements(self::MATERIALS),
            )
            ->then(function (int $pmin, int $pmax, string $brand, string $material): void {
                if ($pmin > $pmax) {
                    [$pmin, $pmax] = [$pmax, $pmin];
                }

                $filters = new FilterSet(
                    priceMin:  $pmin,
                    priceMax:  $pmax,
                    brands:    [$brand],
                    materials: [$material],
                );

                $page = $this->service->query(
                    categoryId: $this->category->id,
                    filters:    $filters,
                    sort:       SortOption::PriceAsc,
                );

                foreach ($page->items() as $product) {
                    /** @var Product $product */
                    $this->assertGreaterThanOrEqual($pmin, (float) $product->price,
                        'Цена < pmin');
                    $this->assertLessThanOrEqual($pmax, (float) $product->price,
                        'Цена > pmax');
                    $this->assertSame($brand, $product->brand);
                    $this->assertSame($material, $product->material);
                }
            });
    }
}
