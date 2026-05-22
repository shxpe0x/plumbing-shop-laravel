<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 79: SEO — sitemap покрывает публичные сущности
// Validates: Requirements 21.4

namespace Tests\Feature\Properties\SEO;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\SEO\Services\SitemapService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property79SitemapCoverageTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_published_products_and_categories_in_sitemap(): void
    {
        $service = new SitemapService();

        $this
            ->forAll(
                Generator\choose(1, 3),
                Generator\choose(1, 4),
            )
            ->then(function (int $catCount, int $productCount) use ($service): void {
                Product::query()->delete();
                // Сначала удаляем подкатегории (childrens), затем верхний уровень.
                Category::query()->whereNotNull('parent_id')->delete();
                Category::query()->whereNull('parent_id')->delete();

                $cats = Category::factory()->count($catCount)->create();
                foreach ($cats as $c) {
                    Product::factory()->count($productCount)
                        ->inCategory($c)
                        ->create(['is_published' => true]);
                }

                $path = $service->generate();
                $xml = file_get_contents($path);
                $this->assertNotFalse($xml);

                foreach ($cats as $c) {
                    $this->assertStringContainsString('/catalog/'.$c->slug, $xml,
                        "Категория {$c->slug} отсутствует в sitemap");
                }
                foreach (Product::all() as $p) {
                    $this->assertStringContainsString('/product/'.$p->slug, $xml,
                        "Товар {$p->slug} отсутствует в sitemap");
                }
            });
    }
}
