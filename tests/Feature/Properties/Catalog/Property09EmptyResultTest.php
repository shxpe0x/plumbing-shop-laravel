<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 9: Каталог — пустой результат и сброс фильтров
// Validates: Requirements 3.7, 3.9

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

final class Property09EmptyResultTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    private CatalogQueryService $service;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new CatalogQueryService();
        $this->category = Category::factory()->create();

        Product::factory()->count(20)->inCategory($this->category)->create([
            'brand' => 'Grohe',
            'price' => 5000,
        ]);
    }

    public function test_unsatisfiable_filter_returns_empty_and_reset_restores(): void
    {
        $this
            ->forAll(Generator\elements(['NonExistent', 'XYZ', 'NotABrand']))
            ->then(function (string $brand): void {
                // Невозможные фильтры → пустой результат (Req 3.7).
                $empty = $this->service->query(
                    categoryId: $this->category->id,
                    filters:    new FilterSet(brands: [$brand]),
                    sort:       SortOption::Newest,
                );
                $this->assertSame(0, $empty->total());

                // Сброс фильтров → возвращается полный набор (Req 3.9).
                $resetFilters = FilterSet::empty();
                $reset = $this->service->query(
                    categoryId: $this->category->id,
                    filters:    $resetFilters,
                    sort:       SortOption::Newest,
                );
                $this->assertSame(20, $reset->total());

                // Категория и сортировка сохраняются: empty() — это пустые
                // фильтры, но категорию мы передаём явно — она не теряется.
                $this->assertTrue($resetFilters->isEmpty());
            });
    }
}
