<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 37: Виджет онлайн-чата
// Validates: Requirements 10.9

namespace Tests\Feature\Properties\Feedback;

use App\Modules\AdminPanel\Models\Setting;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class Property37ChatWidgetTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_widget_visibility_iff_chat_enabled(): void
    {
        $this
            ->forAll(Generator\elements([true, false]))
            ->then(function (bool $enabled): void {
                $settings = Setting::current();
                $settings->chat_enabled = $enabled;
                $settings->save();
                Cache::flush();

                $html = $this->get('/')->getContent();
                if ($enabled) {
                    // Видимый элемент — кнопка с aria-label «Открыть чат».
                    $this->assertStringContainsString('Открыть чат', $html);
                } else {
                    $this->assertStringNotContainsString('Открыть чат', $html);
                }
            });
    }
}
