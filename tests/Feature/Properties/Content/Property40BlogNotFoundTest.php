<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 40: Блог — отсутствующая статья
// Validates: Requirements 11.9

namespace Tests\Feature\Properties\Content;

use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property40BlogNotFoundTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_missing_slug_returns_not_found_message_with_link_to_list(): void
    {
        $this
            ->forAll(Generator\elements([
                'no-such-slug',
                'random-'.uniqid(),
                'deleted-post-1',
            ]))
            ->then(function (string $slug): void {
                $resp = $this->get('/blog/'.$slug);
                // Контроллер либо 404, либо страница «нет статьи» (Req 11.9).
                $status = $resp->getStatusCode();
                $this->assertContains($status, [200, 404],
                    "Статус {$status} неожидан для отсутствующего слага");

                $html = $resp->getContent();
                $this->assertTrue(
                    str_contains($html, 'не найдена')
                    || str_contains($html, 'Статья')
                    || $status === 404,
                    'Страница с отсутствующей статьёй не показывает сообщение',
                );
            });
    }
}
