<?php

declare(strict_types=1);

// Feature: plumbing-shop, Integration: применение настроек на Storefront ≤60 сек
// Validates: Requirements 16.8 (task 16.6)

namespace Tests\Feature\Properties\Settings;

use App\Models\User;
use App\Modules\AdminPanel\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class Property66ApplySpeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_save_clears_cache_so_storefront_sees_chat_change(): void
    {
        $admin = User::factory()->administrator()->create();

        // Сохраним прокси-значение в кэше, чтобы проверить факт инвалидации.
        Cache::put('chat-state', 'before', 60);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'contact_phones' => ['+71234567890'],
            'contact_emails' => ['a@b.example'],
            'address'        => str_repeat('a', 10),
            'chat_enabled'   => '1',
        ]);

        // Cache::flush() вызывается в AdminSettingsController::update().
        $this->assertNull(Cache::get('chat-state'),
            'Кэш не очищен после сохранения настроек');

        $settings = Setting::current()->fresh();
        $this->assertTrue((bool) $settings->chat_enabled);
    }
}
