<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Modules\AdminPanel\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Покрывает задачу 13.3: виджет онлайн-чата отображается тогда и только тогда,
 * когда `settings.chat_enabled = true`.
 *
 * Validates: Requirements 10.9.
 */
final class ChatWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_widget_is_hidden_when_chat_disabled(): void
    {
        $settings = Setting::current();
        $settings->chat_enabled = false;
        $settings->save();

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('aria-label="Открыть чат"', false);
    }

    public function test_widget_is_visible_when_chat_enabled(): void
    {
        $settings = Setting::current();
        $settings->chat_enabled = true;
        $settings->save();

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('aria-label="Открыть чат"', false);
    }
}
