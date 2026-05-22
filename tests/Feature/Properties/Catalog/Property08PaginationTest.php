<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 8: Каталог — пагинация в категории
// Validates: Requirements 3.6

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

final class Property08PaginationTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    private CatalogQueryService $service;
    private Category $category;
    private int $totalCount;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CatalogQueryService();
        $this->category = Category::factory()->create();

        // Создаём ~80 товаров — достаточно, чтобы проверить >24/страница.
        $this->totalCount = 80;
        Product::factory()->count($this->totalCount)->inCategory($this->category)->create();
    }

    public function test_pagination_produces_pages_no_more_than_24(): void
    {
        $perPage = CatalogQueryService::PER_PAGE;
        $expectedPages = (int) ceil($this->totalCount / $perPage);

        $this
            ->forAll(Generator\choose(1, $expectedPages))
            ->then(function (int $page) use ($perPage): void {
                $paginator = $this->service->query(
                    categoryId: $this->category->id,
                    filters:    new FilterSet(),
                    sort:       SortOption::Newest,
                    page:       $page,
                );

                // Каждая страница не превышает 24 элементов (Req 3.6).
                $this->assertLessThanOrEqual($perPage, count($paginator->items()));
                $this->assertSame($this->totalCount, (int) $paginator->total());
                $this->assertSame($perPage, (int) $paginator->perPage());
            });
    }
}
