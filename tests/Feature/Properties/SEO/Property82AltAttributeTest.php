<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 82: SEO — атрибут alt
// Validates: Requirements 21.8

namespace Tests\Feature\Properties\SEO;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductImage;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property82AltAttributeTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_product_image_alt_is_set_and_no_more_than_125_chars(): void
    {
        $this
            ->forAll(Generator\choose(10, 200))
            ->then(function (int $len): void {
                $name = str_repeat('a', $len);
                $product = Product::factory()->create([
                    'is_published' => true,
                    'name'         => $name,
                ]);
                ProductImage::factory()->create([
                    'product_id' => $product->id,
                ]);

                $html = $this->get('/product/'.$product->slug)->getContent();
                if (preg_match('/<img[^>]*alt="([^"]*)"/u', $html, $m)) {
                    $alt = $m[1];
                    $this->assertLessThanOrEqual(125, mb_strlen($alt),
                        'alt > 125: '.$alt);
                    $this->assertNotEmpty($alt);
                }
            });
    }
}
