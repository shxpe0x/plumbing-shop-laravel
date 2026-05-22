<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 1: Главная — отсутствие активных акций скрывает блок «Акции»
// Validates: Requirements 1.4

namespace Tests\Feature\Properties\Catalog;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Promotion;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property01PromotionsHiddenTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_no_active_promotions_hides_the_promotions_block(): void
    {
        $this
            ->forAll(Generator\elements(['expired', 'future', 'unpublished', 'none']))
            ->then(function (string $kind): void {
                Promotion::query()->delete();

                $product = Product::factory()->create(['is_published' => true]);

                if ($kind === 'expired') {
                    Promotion::create([
                        'product_id'   => $product->id,
                        'kind'         => 'temporary',
                        'discount_percent' => 10,
                        'starts_at'    => now()->subDays(10),
                        'ends_at'      => now()->subDay(),
                        'is_published' => true,
                    ]);
                } elseif ($kind === 'future') {
                    Promotion::create([
                        'product_id'   => $product->id,
                        'kind'         => 'temporary',
                        'discount_percent' => 10,
                        'starts_at'    => now()->addDay(),
                        'ends_at'      => now()->addDays(10),
                        'is_published' => true,
                    ]);
                } elseif ($kind === 'unpublished') {
                    Promotion::create([
                        'product_id'   => $product->id,
                        'kind'         => 'temporary',
                        'discount_percent' => 10,
                        'starts_at'    => now()->subDay(),
                        'ends_at'      => now()->addDay(),
                        'is_published' => false,
                    ]);
                }
                // 'none' — нет записей вообще

                $html = $this->get('/')->getContent();
                // Заголовок секции «Акции» не должен встречаться, либо сама секция
                // помечена пустой. Минимум: заголовок «Активные акции» отсутствует.
                $this->assertStringNotContainsString('Активные акции', $html,
                    "Блок «Акции» не скрыт при сценарии {$kind}");
            });
    }
}
