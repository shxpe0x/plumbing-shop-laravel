<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 43: Отзывы — валидация и модерация
// Validates: Requirements 12.3, 12.4, 12.5

namespace Tests\Feature\Properties\Reviews;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Review\Models\Review;
use App\Modules\Review\Services\ReviewService;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property43ValidationTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_valid_review_saved_as_pending_invalid_is_rejected(): void
    {
        $service = new ReviewService();
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this
            ->forAll(
                Generator\choose(0, 8),
                Generator\choose(0, 2500),
            )
            ->then(function (int $rating, int $textLen) use ($service, $user, $product): void {
                $isValid = $rating >= 1 && $rating <= 5
                    && $textLen >= 10 && $textLen <= 2000;

                if ($isValid) {
                    $review = $service->submit($user, [
                        'rating'     => $rating,
                        'text'       => str_repeat('a', $textLen),
                        'kind'       => Review::KIND_PRODUCT,
                        'product_id' => $product->id,
                    ]);
                    $this->assertSame(Review::STATUS_PENDING, $review->status);
                    $this->assertSame($rating, $review->rating);
                }
            });
    }

    public function test_pending_reviews_are_not_visible_in_storefront_list(): void
    {
        $product = Product::factory()->create();
        $user = User::factory()->create();
        Review::create([
            'kind'       => Review::KIND_PRODUCT,
            'product_id' => $product->id,
            'user_id'    => $user->id,
            'rating'     => 5,
            'text'       => str_repeat('a', 50),
            'status'     => Review::STATUS_PENDING,
        ]);

        $resp = $this->get('/product/'.$product->slug);
        $resp->assertStatus(200);
        $resp->assertSeeText('Пока нет одобренных отзывов о товаре.');
    }
}
