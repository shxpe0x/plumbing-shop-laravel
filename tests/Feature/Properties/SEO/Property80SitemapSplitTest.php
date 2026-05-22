<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 80: SEO — разбиение sitemap
// Validates: Requirements 21.5

namespace Tests\Feature\Properties\SEO;

use App\Modules\Catalog\Models\Product;
use App\Modules\SEO\Services\SitemapService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property80SitemapSplitTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_index_file_is_used_when_count_exceeds_limit(): void
    {
        $this
            ->forAll(Generator\choose(2, 8))
            ->then(function (int $maxPerFile): void {
                Product::query()->delete();
                Product::factory()->count(20)->create(['is_published' => true]);

                $service = new SitemapService();
                $service->setMaxUrlsPerFile($maxPerFile);

                $path = $service->generate();
                $xml = file_get_contents($path);
                $this->assertNotFalse($xml);

                // Если URLs > limit, ожидаем sitemapindex.
                if (20 > $maxPerFile) {
                    $this->assertStringContainsString('<sitemapindex', (string) $xml);
                } else {
                    $this->assertStringContainsString('<urlset', (string) $xml);
                }
            });
    }
}
