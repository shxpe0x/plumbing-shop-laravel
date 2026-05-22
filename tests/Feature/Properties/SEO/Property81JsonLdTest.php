<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 81: SEO — JSON-LD
// Validates: Requirements 21.7

namespace Tests\Feature\Properties\SEO;

use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property81JsonLdTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_product_page_contains_jsonld_with_required_fields(): void
    {
        $this
            ->forAll(Generator\choose(100, 999_999))
            ->then(function (int $priceCents): void {
                $product = Product::factory()->create([
                    'is_published' => true,
                    'price'        => number_format($priceCents / 100, 2, '.', ''),
                ]);

                $html = $this->get('/product/'.$product->slug)->getContent();

                $this->assertStringContainsString('application/ld+json', $html);
                $this->assertStringContainsString('"@type":"Product"', $html);
                $this->assertStringContainsString('"name":', $html);
                $this->assertStringContainsString('"offers":', $html);
            });
    }
}
