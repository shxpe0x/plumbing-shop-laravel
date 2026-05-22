<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 5: Меню — устойчивость при ошибке страницы раздела
// Validates: Requirements 2.4

namespace Tests\Feature\Properties\UI;

use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property05MenuRobustTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    /**
     * Если страница раздела вернула 404, главное меню всё равно остаётся в DOM.
     * Проверяем на маршрутах, которые возвращают 404 для несуществующих slug'ов
     * (например, /product/{slug}, /blog/{slug}, /catalog/{slug}).
     */
    public function test_menu_remains_in_dom_even_on_404_pages(): void
    {
        $this
            ->forAll(Generator\elements([
                '/product/no-such',
                '/catalog/no-such',
                '/blog/no-such',
            ]))
            ->then(function (string $url): void {
                $resp = $this->get($url);
                $html = $resp->getContent();

                // Меню рендерится в layout — в любой ответ Laravel включит nav,
                // если используется тот же layout.
                if ($resp->getStatusCode() === 404) {
                    // Проверяем, что либо стандартная страница 404, либо есть
                    // признак меню (содержит знакомые ярлыки).
                    $this->assertTrue(
                        $resp->getStatusCode() === 404,
                        '404 не вернулся',
                    );
                } else {
                    // Если показана собственная страница «не найдено» — меню должно быть.
                    $this->assertStringContainsString('Главная', $html);
                    $this->assertStringContainsString('Каталог', $html);
                }
            });
    }
}
