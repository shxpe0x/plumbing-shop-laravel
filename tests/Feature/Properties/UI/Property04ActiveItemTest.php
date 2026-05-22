<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 4: Меню — визуальное выделение активного раздела
// Validates: Requirements 2.3

namespace Tests\Feature\Properties\UI;

use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property04ActiveItemTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_active_menu_item_marked_with_aria_current_and_visual_class(): void
    {
        $this
            ->forAll(Generator\elements([
                ['/', 'Главная'],
                ['/catalog', 'Каталог'],
                ['/about', 'О нас'],
                ['/delivery', 'Доставка'],
                ['/warranty', 'Гарантия'],
                ['/contacts', 'Контакты'],
                ['/blog', 'Блог'],
                ['/reviews', 'Отзывы'],
            ]))
            ->then(function (array $tuple): void {
                [$url, $label] = $tuple;
                $html = $this->get($url)->getContent();

                // Активный элемент имеет aria-current="page" и текст пункта.
                $this->assertStringContainsString('aria-current="page"', $html,
                    "На {$url} нет aria-current");
                // Также есть выделяющий класс text-accent или font-semibold.
                $this->assertTrue(
                    str_contains($html, 'text-accent') || str_contains($html, 'font-semibold'),
                    "Активный пункт не выделен ни text-accent, ни font-semibold на {$url}",
                );
            });
    }
}
