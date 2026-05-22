<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 72: Безопасность — экранирование вывода
// Validates: Requirements 20.3

namespace Tests\Feature\Properties\Security;

use App\Modules\Catalog\Models\Product;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property72BladeEscapeTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_user_input_is_escaped_in_html_output(): void
    {
        $this
            ->forAll(Generator\elements([
                '<b>bold</b>',
                "&'><\"",
                '<script>x</script>',
                '<img onerror=alert(1)>',
            ]))
            ->then(function (string $payload): void {
                $product = Product::factory()->create([
                    'is_published' => true,
                    'name'         => $payload,
                    'description'  => $payload,
                ]);

                $html = $this->get('/product/'.$product->slug)->getContent();

                // Удаляем JSON-LD блок (там JSON, не HTML — другой механизм защиты).
                $htmlNoJsonLd = preg_replace(
                    '#<script type="application/ld\+json">.*?</script>#s',
                    '',
                    $html,
                ) ?? $html;

                // Проверка: символ "<" из payload должен быть HTML-encoded хотя бы где-то.
                if (str_contains($payload, '<')) {
                    $this->assertStringContainsString('&lt;', $htmlNoJsonLd);
                }

                // Не должно быть выполнимого <img onerror=...> — Blade {{ }} экранирует.
                $this->assertStringNotContainsString('<img onerror=alert(1)>', $htmlNoJsonLd);
                // Не должно быть <b>bold</b> в виде HTML тегов от пользователя.
                $this->assertStringNotContainsString('<b>bold</b>', $htmlNoJsonLd);
            });
    }
}
