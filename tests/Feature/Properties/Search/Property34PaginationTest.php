<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 34: Поиск — пагинация результатов
// Validates: Requirements 9.4, 9.6

namespace Tests\Feature\Properties\Search;

use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property34PaginationTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_results_page_holds_at_most_24_and_empty_q_message_shown(): void
    {
        Product::factory()->count(50)->create([
            'is_published' => true,
            'brand'        => 'Grohe',
        ]);

        $this
            ->forAll(Generator\elements(['Grohe', 'неизвестныйбренд']))
            ->then(function (string $q): void {
                $html = $this->get('/search?q='.$q)->getContent();

                if ($q === 'Grohe') {
                    // 50 / 24 = 3 страницы; на странице — ≤24 product cards.
                    $countMatches = preg_match_all('/href="\/product\//', $html);
                    $this->assertLessThanOrEqual(24, (int) $countMatches);
                } else {
                    // Пустой результат — сообщение и ссылка на каталог.
                    $this->assertStringContainsString('ничего не найдено', $html);
                    $this->assertStringContainsString('catalog', $html);
                }
            });
    }
}
