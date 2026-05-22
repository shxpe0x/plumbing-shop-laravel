<?php

declare(strict_types=1);

namespace Tests\Unit\Catalog;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\CatalogQueryService;
use App\Modules\Catalog\Services\FilterSet;
use App\Modules\Catalog\Services\SortOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Покрытие задачи 3.2 (CatalogQueryService).
 *
 * Конкретные требования:
 *  - 3.3 фильтры: множественный выбор + диапазон цены.
 *  - 3.4 сортировка: четыре варианта.
 *  - 3.6 пагинация по 24, страница категории включает подкатегории.
 *  - 3.8 валидация диапазона цены (отказ при pmin > pmax / нечисловое).
 */
final class CatalogQueryServiceTest extends TestCase
{
    use RefreshDatabase;

    private CatalogQueryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CatalogQueryService();
    }

    public function test_filter_set_rejects_inverted_price_range(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FilterSet(priceMin: 500, priceMax: 100);
    }

    public function test_filter_set_rejects_price_out_of_bounds(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FilterSet(priceMin: -1);
    }

    public function test_filter_set_rejects_price_above_upper_bound(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new FilterSet(priceMax: 10_000_000);
    }

    public function test_filter_set_from_request_rejects_non_numeric_price(): void
    {
        $this->expectException(InvalidArgumentException::class);

        FilterSet::fromRequest(['pmin' => 'abc']);
    }

    public function test_filter_set_from_request_parses_csv_lists(): void
    {
        $set = FilterSet::fromRequest([
            'pmin'         => '100',
            'pmax'         => '5000',
            'brands'       => 'Grohe,Hansgrohe,Grohe',
            'availability' => 'in_stock',
        ]);

        $this->assertSame(100, $set->priceMin);
        $this->assertSame(5000, $set->priceMax);
        // Дубликаты исключаются, исходный порядок сохранён.
        $this->assertSame(['Grohe', 'Hansgrohe'], $set->brands);
        $this->assertSame(['in_stock'], $set->availability);
    }

    public function test_filter_set_from_request_rejects_invalid_availability(): void
    {
        $this->expectException(InvalidArgumentException::class);

        FilterSet::fromRequest(['availability' => 'pre_order']);
    }

    public function test_query_filters_by_brand_and_price(): void
    {
        $category = Category::factory()->create();

        Product::factory()->inCategory($category)->create([
            'brand' => 'Grohe',
            'price' => 1_000,
        ]);
        Product::factory()->inCategory($category)->create([
            'brand' => 'Hansgrohe',
            'price' => 2_000,
        ]);
        $expected = Product::factory()->inCategory($category)->create([
            'brand' => 'Grohe',
            'price' => 1_500,
        ]);

        $page = $this->service->query(
            categoryId: $category->id,
            filters: new FilterSet(
                priceMin: 1_200,
                priceMax: 1_800,
                brands: ['Grohe'],
            ),
            sort: SortOption::PriceAsc,
        );

        $this->assertSame(1, $page->total());
        $this->assertSame($expected->id, $page->items()[0]->id);
    }

    public function test_query_includes_subcategory_products(): void
    {
        $parent = Category::factory()->create();
        $child  = Category::factory()->childOf($parent)->create();

        $direct = Product::factory()->inCategory($parent)->create();
        $nested = Product::factory()->inCategory($child)->create();
        // Товар вне категории — не должен попасть в результат.
        Product::factory()->inCategory(Category::factory()->create())->create();

        $page = $this->service->query(
            categoryId: $parent->id,
            filters: FilterSet::empty(),
            sort: SortOption::Newest,
        );

        $this->assertSame(2, $page->total());
        $ids = collect($page->items())->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$direct->id, $nested->id], $ids);
    }

    public function test_query_excludes_unpublished_products(): void
    {
        $category = Category::factory()->create();

        Product::factory()->inCategory($category)->create();
        Product::factory()->inCategory($category)->unpublished()->create();

        $page = $this->service->query(
            categoryId: $category->id,
            filters: FilterSet::empty(),
            sort: SortOption::Newest,
        );

        $this->assertSame(1, $page->total());
    }

    public function test_query_paginates_by_24(): void
    {
        $category = Category::factory()->create();

        Product::factory()->inCategory($category)->count(30)->create();

        $page1 = $this->service->query(
            categoryId: $category->id,
            filters: FilterSet::empty(),
            sort: SortOption::Newest,
            page: 1,
        );
        $page2 = $this->service->query(
            categoryId: $category->id,
            filters: FilterSet::empty(),
            sort: SortOption::Newest,
            page: 2,
        );

        $this->assertSame(30, $page1->total());
        $this->assertSame(24, $page1->perPage());
        $this->assertCount(24, $page1->items());
        $this->assertCount(6, $page2->items());
    }

    public function test_query_sorts_by_price_ascending_and_descending(): void
    {
        $category = Category::factory()->create();

        Product::factory()->inCategory($category)->create(['price' => 300]);
        Product::factory()->inCategory($category)->create(['price' => 100]);
        Product::factory()->inCategory($category)->create(['price' => 200]);

        $asc = $this->service->query(
            categoryId: $category->id,
            filters: FilterSet::empty(),
            sort: SortOption::PriceAsc,
        );
        $prices = collect($asc->items())->map(fn ($p) => (int) $p->price)->all();
        $this->assertSame([100, 200, 300], $prices);

        $desc = $this->service->query(
            categoryId: $category->id,
            filters: FilterSet::empty(),
            sort: SortOption::PriceDesc,
        );
        $prices = collect($desc->items())->map(fn ($p) => (int) $p->price)->all();
        $this->assertSame([300, 200, 100], $prices);
    }

    public function test_query_returns_empty_paginator_when_filters_match_nothing(): void
    {
        $category = Category::factory()->create();
        Product::factory()->inCategory($category)->create(['brand' => 'Grohe']);

        $page = $this->service->query(
            categoryId: $category->id,
            filters: new FilterSet(brands: ['Iddis']),
            sort: SortOption::Newest,
        );

        $this->assertSame(0, $page->total());
        $this->assertCount(0, $page->items());
    }

    public function test_sort_option_from_string_falls_back_to_newest(): void
    {
        $this->assertSame(SortOption::Newest, SortOption::fromString(null));
        $this->assertSame(SortOption::Newest, SortOption::fromString(''));
        $this->assertSame(SortOption::Newest, SortOption::fromString('garbage'));
        $this->assertSame(SortOption::PriceAsc, SortOption::fromString('price_asc'));
    }
}
