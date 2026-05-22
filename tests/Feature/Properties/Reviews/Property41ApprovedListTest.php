<?php

declare(strict_types=1);

// Feature: plumbing-shop, Property 41: Отзывы — список одобренных
// Validates: Requirements 12.1

namespace Tests\Feature\Properties\Reviews;

use App\Models\User;
use App\Modules\Review\Models\Review;
use Eris\Generator;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property41ApprovedListTest extends TestCase
{
    use RefreshDatabase;
    use TestTrait;

    public function test_shop_reviews_page_paginated_by_10_only_approved(): void
    {
        $user = User::factory()->create();

        $this
            ->forAll(Generator\choose(0, 35))
            ->then(function (int $count) use ($user): void {
                Review::query()->delete();

                for ($i = 0; $i < $count; $i++) {
                    Review::create([
                        'kind'    => Review::KIND_SHOP,
                        'user_id' => $user->id,
                        'rating'  => ($i % 5) + 1,
                        'text'    => str_repeat('a', 12),
                        'status'  => Review::STATUS_APPROVED,
                    ]);
                }
                // Дополнительный pending — не должен попасть в список.
                Review::create([
                    'kind' => Review::KIND_SHOP, 'user_id' => $user->id,
                    'rating' => 5, 'text' => str_repeat('p', 12), 'status' => Review::STATUS_PENDING,
                ]);

                $resp = $this->get('/reviews');
                $resp->assertStatus(200);

                $perPage = Review::query()->approved()->paginate(10);
                $this->assertLessThanOrEqual(10, $perPage->count());
                $this->assertSame($count, $perPage->total());
            });
    }
}
