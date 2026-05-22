<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 78: SEO — семантика
// Validates: Requirements 21.3

namespace Tests\Feature\Properties\SEO;

use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property78SemanticsTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_each_public_page_has_exactly_one_main_and_one_h1(): void
    {
        $product = Product::factory()->create(['is_published' => true]);

        $this
            ->forAll(Generator\elements([
                '/',
                '/catalog',
                '/about',
                '/delivery',
                '/warranty',
                '/contacts',
                '/blog',
                '/reviews',
                '/cart',
                '/product/'.$product->slug,
            ]))
            ->then(function (string $url): void {
                $html = $this->get($url)->getContent();

                $mainCount = preg_match_all('/<main[\s>]/i', $html);
                $h1Count = preg_match_all('/<h1[\s>]/i', $html);

                $this->assertSame(1, $mainCount, "Страница {$url}: <main> = {$mainCount}");
                $this->assertSame(1, $h1Count, "Страница {$url}: <h1> = {$h1Count}");
            });
    }
}
