<?php

declare(strict_types=1);

// Feature: plumbing-shop, robots.txt — конкретный пример (task 18.14)
// Validates: Requirements 21.6

namespace Tests\Feature\Properties\SEO;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property90RobotsTxtTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_contains_sitemap_directive(): void
    {
        $resp = $this->get('/robots.txt');
        $resp->assertStatus(200);
        $resp->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        $body = $resp->getContent();
        $this->assertStringContainsString('Sitemap:', $body);
        $this->assertStringContainsString('sitemap.xml', $body);
        $this->assertStringContainsString('Disallow:', $body);
    }
}
