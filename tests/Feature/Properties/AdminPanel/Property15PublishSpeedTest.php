<?php

declare(strict_types=1);

// Feature: plumbing-shop, Integration: применение публикации статьи на Storefront ≤60 сек
// Validates: Requirements 15.4 (task 15.20)

namespace Tests\Feature\Properties\AdminPanel;

use App\Models\User;
use App\Modules\Content\Models\BlogPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property15PublishSpeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_post_is_immediately_visible_in_blog_index(): void
    {
        $cm = User::factory()->contentManager()->create();

        // Создаём статью через admin.
        $resp = $this->actingAs($cm)->post(route('admin.blog.store'), [
            'title' => 'Новая статья 60-сек тест',
            'body'  => 'Проверочный контент',
            'category' => BlogPost::CATEGORY_CHOICE,
            'is_published' => '1',
        ]);
        $resp->assertRedirect(route('admin.blog.index'));

        $post = BlogPost::query()->where('title', 'Новая статья 60-сек тест')->first();
        $this->assertNotNull($post);
        $this->assertTrue($post->is_published);
        $this->assertNotNull($post->published_at);

        // Storefront /blog должен вернуть статью без задержки (event-driven).
        auth()->guard('web')->logout();
        $html = $this->get('/blog')->getContent();
        $this->assertStringContainsString('60-сек тест', $html);
    }
}
