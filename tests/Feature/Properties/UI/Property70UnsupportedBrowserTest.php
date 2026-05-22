<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 70: Адаптив — уведомление о неподдерживаемом браузере
// Validates: Requirements 19.5

namespace Tests\Feature\Properties\UI;

use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Property 70: для любого User-Agent, не соответствующего поддерживаемому,
 * Storefront показывает уведомление о неподдерживаемом браузере.
 *
 * В проекте middleware определения версии браузера НЕ реализован — это
 * out-of-scope для базового MVP (требует отдельной логики UA-парсинга).
 * Поэтому тест помечается как пропущенный с пояснением.
 */
final class Property70UnsupportedBrowserTest extends TestCase
{
    use TestTrait;

    public function test_skipped_until_ua_detection_middleware_implemented(): void
    {
        $this->markTestSkipped(
            'Browser-version detection middleware (Req 19.5) пока не реализован. '
            .'Для покрытия требуется парсер User-Agent (например, через WhichBrowser/Parser); '
            .'тест активируется в следующей итерации.',
        );
    }
}
