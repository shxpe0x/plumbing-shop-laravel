<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 3: Меню — единое и стабильное на всех публичных страницах
// Validates: Requirements 2.1, 19.6

namespace Tests\Feature\Properties\UI;

use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property03MenuStableTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    private const ITEMS = [
        'Главная',
        'Каталог товаров',
        'О нас',
        'Доставка и оплата',
        'Гарантия и возврат',
        'Контакты',
        'Блог',
        'Отзывы',
    ];

    public function test_menu_has_8_items_in_fixed_order_on_every_public_page(): void
    {
        $this
            ->forAll(Generator\elements([
                '/', '/catalog', '/about', '/delivery', '/warranty',
                '/contacts', '/blog', '/reviews', '/cart', '/callback',
            ]))
            ->then(function (string $url): void {
                $html = $this->get($url)->getContent();

                // Извлекаем только блок главного меню (header > nav).
                if (preg_match('#<nav[^>]*aria-label="Главная навигация".*?</nav>#s', $html, $m)) {
                    $navHtml = $m[0];
                } else {
                    // Fallback: первый <nav>.
                    if (preg_match('#<nav.*?</nav>#s', $html, $m2)) {
                        $navHtml = $m2[0];
                    } else {
                        $this->fail("На {$url} не найден тег <nav>");
                    }
                }

                // Проверяем порядок: позиция первого вхождения каждого пункта
                // должна быть строго возрастающей.
                $positions = [];
                foreach (self::ITEMS as $item) {
                    $pos = strpos($navHtml, $item);
                    $this->assertNotFalse($pos, "Пункт «{$item}» отсутствует в главной навигации на {$url}");
                    $positions[] = $pos;
                }

                // Возрастающая последовательность.
                for ($i = 1; $i < count($positions); $i++) {
                    $this->assertGreaterThan($positions[$i - 1], $positions[$i],
                        "Пункт «".self::ITEMS[$i]."» идёт раньше «".self::ITEMS[$i-1]."» на {$url}");
                }
            });
    }
}
