<?php

declare(strict_types=1);

namespace Tests\Feature\SEO;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Покрывает задачу 18.6: семантическая разметка Storefront-лэйаута.
 *
 * - В каждом Blade-лэйауте ровно один `<main>` и не более одного `<h1>`.
 * - Используются семантические элементы header / nav / main / footer.
 *
 * Validates: Requirements 21.3, 21.8.
 */
final class SemanticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_has_exactly_one_main_element(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        $html = (string) $response->getContent();

        $this->assertSame(
            1,
            substr_count($html, '<main'),
            'Главная страница должна содержать ровно один тег <main> (Req 21.3).'
        );
    }

    public function test_homepage_has_at_most_one_h1_element(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        $html = (string) $response->getContent();
        $count = substr_count($html, '<h1');

        $this->assertLessThanOrEqual(
            1,
            $count,
            'Главная страница должна содержать не более одного тега <h1> (Req 21.3).'
        );
    }

    public function test_homepage_uses_semantic_layout_elements(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        $html = (string) $response->getContent();

        $this->assertStringContainsString(
            '<header',
            $html,
            'Storefront-лэйаут должен содержать <header> (Req 21.3).'
        );
        $this->assertStringContainsString(
            '<nav',
            $html,
            'Storefront-лэйаут должен содержать <nav> в шапке (Req 21.3).'
        );
        $this->assertStringContainsString(
            '<footer',
            $html,
            'Storefront-лэйаут должен содержать <footer> (Req 21.3).'
        );
    }

    public function test_main_navigation_has_accessible_label(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        $html = (string) $response->getContent();

        $this->assertMatchesRegularExpression(
            '/<nav[^>]*aria-label="[^"]+"/',
            $html,
            'Главная навигация (<nav>) должна иметь aria-label для доступности (Req 21.3).'
        );
    }
}
