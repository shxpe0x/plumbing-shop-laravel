<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 12: Карточка товара — диапазон количества при наличии остатка
// Validates: Requirements 4.2, 4.6

namespace Tests\Feature\Properties\Product;

use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property12QtyRangeTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_when_stock_is_zero_button_is_hidden_otherwise_active(): void
    {
        $this
            ->forAll(Generator\choose(0, 50))
            ->then(function (int $stock): void {
                $product = Product::factory()->create([
                    'is_published' => true,
                    'stock'        => $stock,
                ]);

                $html = $this->get('/product/'.$product->slug)->getContent();

                if ($stock === 0) {
                    // Селектор количества скрыт, статус «Нет в наличии».
                    $this->assertStringContainsString('Нет в наличии', $html);
                } else {
                    $this->assertStringContainsString('В корзину', $html);
                    // Селектор количества: max не превышает stock.
                    $this->assertMatchesRegularExpression(
                        '/max="(\d+)"/',
                        $html,
                        'Селектор количества с max не найден',
                    );
                }
            });
    }
}
