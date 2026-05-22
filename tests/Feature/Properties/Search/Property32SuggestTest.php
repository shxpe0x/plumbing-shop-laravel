<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 32: Поиск — поле и подсказки
// Validates: Requirements 9.1, 9.2, 9.5

namespace Tests\Feature\Properties\Search;

use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property32SuggestTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_suggest_returns_at_most_10_for_valid_q_and_empty_for_short(): void
    {
        Product::factory()->count(30)->create([
            'is_published' => true,
            'name'         => 'Смеситель кухонный Test',
        ]);

        $this
            ->forAll(Generator\choose(0, 100))
            ->then(function (int $len): void {
                $q = str_repeat('s', $len);
                $resp = $this->getJson('/search/suggest?q='.$q);
                $resp->assertStatus(200);
                $items = $resp->json('items') ?? [];

                if (mb_strlen(trim($q)) < 2 || mb_strlen(trim($q)) > 100) {
                    $this->assertCount(0, $items, "len={$len}: должны быть пустые подсказки");
                } else {
                    $this->assertLessThanOrEqual(10, count($items),
                        "len={$len}: подсказок > 10");
                }
            });
    }
}
