<?php

declare(strict_types=1);

namespace Tests\Feature\SEO;

use Tests\TestCase;

/**
 * Покрывает задачу 18.4 (`/robots.txt`) — Requirement 21.6.
 *
 * Маршрут SHALL отдавать `text/plain` тело с ссылкой `Sitemap:` и
 * как минимум одной директивой `Disallow:` для поисковых роботов.
 */
final class RobotsTxtTest extends TestCase
{
    public function test_robots_txt_is_served_as_plain_text_with_sitemap_and_disallow(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertStatus(200);

        $contentType = (string) $response->headers->get('Content-Type');
        $this->assertStringStartsWith(
            'text/plain',
            $contentType,
            'robots.txt должен отдаваться как text/plain.'
        );

        $body = $response->getContent();
        $this->assertIsString($body);
        $this->assertStringContainsString(
            'Sitemap:',
            $body,
            'robots.txt должен содержать ссылку Sitemap: на карту сайта.'
        );
        $this->assertMatchesRegularExpression(
            '/^Disallow:\s+\S+/m',
            $body,
            'robots.txt должен содержать минимум одну директиву Disallow:.'
        );
    }
}
