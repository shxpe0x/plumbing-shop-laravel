<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 16: Карточка товара — корректность блока отзывов
// Validates: Requirements 4.7

namespace Tests\Feature\Properties\Product;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Review\Models\Review;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property16ReviewsBlockTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_average_rating_in_1_5_and_count_matches_approved(): void
    {
        $product = Product::factory()->create();
        $user = User::factory()->create();

        $this
            ->forAll(
                Generator\choose(0, 25),
                Generator\choose(1, 5),
            )
            ->then(function (int $count, int $rating) use ($product, $user): void {
                Review::query()->where('product_id', $product->id)->delete();

                for ($i = 0; $i < $count; $i++) {
                    Review::create([
                        'kind'       => Review::KIND_PRODUCT,
                        'product_id' => $product->id,
                        'user_id'    => $user->id,
                        'rating'     => $rating,
                        'text'       => str_repeat('a', 12),
                        'status'     => Review::STATUS_APPROVED,
                    ]);
                }

                $approvedCount = Review::query()
                    ->where('product_id', $product->id)
                    ->approved()
                    ->count();
                $this->assertSame($count, $approvedCount);

                if ($count > 0) {
                    $avg = (float) Review::query()
                        ->where('product_id', $product->id)
                        ->approved()
                        ->avg('rating');
                    $this->assertGreaterThanOrEqual(1.0, $avg);
                    $this->assertLessThanOrEqual(5.0, $avg);
                }
            });
    }
}
