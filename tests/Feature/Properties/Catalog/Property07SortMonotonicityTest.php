<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 7: Каталог — монотонность сортировки
// Validates: Requirements 3.4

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

final class Property07SortMonotonicityTest extends TestCase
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

        // 50 товаров с разной ценой/датой для устойчивой проверки сортировки.
        foreach (range(1, 50) as $i) {
            Product::factory()->inCategory($this->category)->create([
                'price'        => 1000 + $i * 137,
                'published_at' => now()->subDays($i),
            ]);
        }
    }

    public function test_sort_options_are_monotonic(): void
    {
        $this
            ->forAll(Generator\elements([
                SortOption::PriceAsc->value,
                SortOption::PriceDesc->value,
                SortOption::Newest->value,
            ]))
            ->then(function (string $value): void {
                $sort = SortOption::from($value);

                $page = $this->service->query(
                    categoryId: $this->category->id,
                    filters:    new FilterSet(),
                    sort:       $sort,
                    perPage:    50,
                );

                $items = $page->items();
                if (count($items) < 2) {
                    return;
                }

                for ($i = 1; $i < count($items); $i++) {
                    $prev = $items[$i - 1];
                    $curr = $items[$i];

                    match ($sort) {
                        SortOption::PriceAsc => $this->assertLessThanOrEqual(
                            (float) $curr->price, (float) $prev->price, 'PriceAsc broken'),
                        SortOption::PriceDesc => $this->assertGreaterThanOrEqual(
                            (float) $curr->price, (float) $prev->price, 'PriceDesc broken'),
                        SortOption::Newest => $this->assertGreaterThanOrEqual(
                            $curr->published_at?->getTimestamp() ?? 0,
                            $prev->published_at?->getTimestamp() ?? 0,
                            'Newest broken'),
                        default => null,
                    };
                }
            });
    }
}
