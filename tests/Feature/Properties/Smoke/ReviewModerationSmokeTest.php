<?php

declare(strict_types=1);

// Feature: plumbing-shop, Smoke модерации отзыва (task 22.3)
// Validates: Requirements 12.5, 12.6

namespace Tests\Feature\Properties\Smoke;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Review\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ReviewModerationSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_review_lifecycle_from_submit_to_approval(): void
    {
        $product = Product::factory()->create();
        $author = User::factory()->create();
        $admin = User::factory()->administrator()->create();

        // 1. Автор оставляет отзыв.
        $this->actingAs($author);
        $this->post('/reviews', [
            'kind'       => Review::KIND_PRODUCT,
            'product_id' => $product->id,
            'rating'     => 5,
            'text'       => 'Отличный товар, рекомендую',
        ])->assertRedirect();

        $review = Review::query()->latest()->first();
        $this->assertNotNull($review);
        $this->assertSame(Review::STATUS_PENDING, $review->status);

        // 2. Гость не видит pending-отзыв на странице товара.
        auth()->guard('web')->logout();
        $html = $this->get('/product/'.$product->slug)->getContent();
        $this->assertStringNotContainsString('Отличный товар', $html);

        // 3. Модератор одобряет.
        $this->actingAs($admin);
        $this->post(route('admin.reviews.approve', $review->id))->assertRedirect();
        $this->assertSame(Review::STATUS_APPROVED, $review->fresh()->status);

        // 4. Теперь отзыв виден на странице товара.
        auth()->guard('web')->logout();
        $html = $this->get('/product/'.$product->slug)->getContent();
        $this->assertStringContainsString('Отличный товар', $html);
    }
}
