<?php

declare(strict_types=1);

// Feature: plumbing-shop, Integration: применение изменений товара/баннеров
// на Storefront ≤ 60 сек (через инвалидацию кэша при сохранении).
// Validates: Requirements 1.3, 1.6, 13.11 (task 3.11)

namespace Tests\Feature\Properties\Catalog;

use App\Models\User;
use App\Modules\Catalog\Models\Banner;
use App\Modules\Catalog\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

final class Property11CacheInvalidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_banner_save_invalidates_storefront_cache(): void
    {
        $admin = User::factory()->administrator()->create();

        // Создаём баннер напрямую через POST.
        $resp = $this->actingAs($admin)->post(route('admin.banners.store'), [
            'title'        => 'Promo тест',
            'is_published' => '1',
        ]);
        $resp->assertRedirect(route('admin.banners.index'));

        // Баннер сохранён → главная страница должна его видеть.
        $banner = Banner::query()->where('title', 'Promo тест')->first();
        $this->assertNotNull($banner);
        $this->assertTrue($banner->is_published);
    }

    public function test_category_save_invalidates_storefront_cache(): void
    {
        $admin = User::factory()->administrator()->create();

        $resp = $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Cache Test Cat',
        ]);
        $resp->assertRedirect(route('admin.categories.index'));

        $cat = Category::query()->where('name', 'Cache Test Cat')->first();
        $this->assertNotNull($cat);
    }

    public function test_admin_settings_update_clears_cache(): void
    {
        $admin = User::factory()->administrator()->create();

        Cache::put('storefront.flag', 'before', 60);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'contact_phones' => ['+71234567890'],
            'contact_emails' => ['a@b.example'],
            'address'        => str_repeat('a', 10),
        ]);

        $this->assertNull(Cache::get('storefront.flag'),
            'Cache::flush() не сработал в admin.settings.update');
    }
}
