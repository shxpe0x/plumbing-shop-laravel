<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 44: Отзывы — решение модератора
// Validates: Requirements 12.6, 12.7, 15.6

namespace Tests\Feature\Properties\Reviews;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Review\Models\Review;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class Property44ModerationTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_approve_publishes_reject_with_reason_persists(): void
    {
        $admin = User::factory()->administrator()->create();
        $author = User::factory()->create();
        $product = Product::factory()->create();

        $this
            ->forAll(
                Generator\elements(['approve', 'reject', 'delete']),
                Generator\choose(5, 500),
            )
            ->then(function (string $action, int $reasonLen) use ($admin, $author, $product): void {
                $review = Review::create([
                    'kind'       => Review::KIND_PRODUCT,
                    'product_id' => $product->id,
                    'user_id'    => $author->id,
                    'rating'     => 5,
                    'text'       => str_repeat('a', 50),
                    'status'     => Review::STATUS_PENDING,
                ]);

                if ($action === 'approve') {
                    $resp = $this->actingAs($admin)->post(route('admin.reviews.approve', $review->id));
                    $resp->assertRedirect();
                    $this->assertSame(Review::STATUS_APPROVED, $review->fresh()->status);
                } elseif ($action === 'reject') {
                    $reason = str_repeat('r', $reasonLen);
                    $resp = $this->actingAs($admin)->post(
                        route('admin.reviews.reject', $review->id),
                        ['rejection_reason' => $reason],
                    );
                    $resp->assertRedirect();
                    $fresh = $review->fresh();
                    $this->assertSame(Review::STATUS_REJECTED, $fresh->status);
                    $this->assertSame($reason, $fresh->rejection_reason);
                } else {
                    $resp = $this->actingAs($admin)->delete(route('admin.reviews.delete', $review->id));
                    $resp->assertRedirect();
                    $this->assertSame(Review::STATUS_DELETED, $review->fresh()->status);
                }
            });
    }
}
