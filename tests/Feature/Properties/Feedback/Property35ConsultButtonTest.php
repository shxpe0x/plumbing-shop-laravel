<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 35: Кнопка «Консультация» на каждой странице
// Validates: Requirements 10.1

namespace Tests\Feature\Properties\Feedback;

use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property35ConsultButtonTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_callback_button_visible_on_every_public_page(): void
    {
        $this
            ->forAll(Generator\elements([
                '/', '/catalog', '/about', '/delivery', '/warranty',
                '/contacts', '/blog', '/reviews', '/cart', '/callback',
            ]))
            ->then(function (string $url): void {
                $html = $this->get($url)->getContent();
                $this->assertNotFalse(strpos($html, 'data-testid="callback-button"'),
                    "Кнопка консультации отсутствует на {$url}");
                // Подпись «Консультация» рядом с кнопкой.
                $this->assertStringContainsString('Консультация', $html);
            });
    }
}
