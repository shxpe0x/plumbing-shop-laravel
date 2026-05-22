<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 33: Поиск — корректность совпадений
// Validates: Requirements 9.3

namespace Tests\Feature\Properties\Search;

use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property33MatchCorrectnessTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_results_contain_query_substring_in_name_sku_or_brand(): void
    {
        $brands = ['Grohe', 'Hansgrohe', 'Iddis', 'Lemark'];

        foreach ($brands as $b) {
            Product::factory()->count(3)->create(['is_published' => true, 'brand' => $b]);
        }

        $this
            ->forAll(Generator\elements($brands))
            ->then(function (string $brand): void {
                $resp = $this->getJson('/search/suggest?q='.$brand);
                $resp->assertStatus(200);
                $items = $resp->json('items') ?? [];
                $this->assertGreaterThan(0, count($items),
                    "Бренд {$brand} должен найти хотя бы один товар");

                $needle = mb_strtolower($brand);
                foreach ($items as $it) {
                    $haystack = mb_strtolower(
                        ($it['name'] ?? '').' '.($it['sku'] ?? '').' '.($it['brand'] ?? '')
                    );
                    $this->assertStringContainsString($needle, $haystack);
                }
            });
    }
}
