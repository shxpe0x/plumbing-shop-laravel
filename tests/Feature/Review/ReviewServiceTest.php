<?php

declare(strict_types=1);

namespace Tests\Feature\Review;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Review\Http\Requests\ReviewFormRequest;
use App\Modules\Review\Models\Review;
use App\Modules\Review\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Покрывает задачу 12.1 — модель Review, сервис ReviewService::submit и
 * валидацию ReviewFormRequest.
 *
 * Связь с требованиями (см. requirements.md):
 *  - Requirement 12.3 — обязательные поля: rating (1..5 целое),
 *                       text (10..2000 символов);
 *  - Requirement 12.4 — невалидные данные отклоняются с per-field
 *                       сообщениями (тесты на rating=0 и text=9 символов);
 *  - Requirement 12.5 — валидный отзыв сохраняется со статусом «pending».
 */
final class ReviewServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Requirement 12.5 — сервис создаёт отзыв в статусе pending.
     */
    public function test_submit_persists_pending_review_for_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $review = (new ReviewService())->submit($user, [
            'kind'       => Review::KIND_PRODUCT,
            'product_id' => $product->id,
            'rating'     => 5,
            'text'       => 'Отличный товар, рекомендую к покупке!',
        ]);

        $this->assertTrue($review->exists);
        $this->assertSame(Review::STATUS_PENDING, $review->status);
        $this->assertSame(Review::KIND_PRODUCT, $review->kind);
        $this->assertSame($product->id, $review->product_id);
        $this->assertSame($user->id, $review->user_id);
        $this->assertSame(5, $review->rating);
        $this->assertSame('Отличный товар, рекомендую к покупке!', $review->text);
        $this->assertNull($review->rejection_reason);

        $this->assertDatabaseHas('reviews', [
            'id'         => $review->id,
            'status'     => Review::STATUS_PENDING,
            'kind'       => Review::KIND_PRODUCT,
            'product_id' => $product->id,
            'user_id'    => $user->id,
            'rating'     => 5,
        ]);
    }

    /**
     * Requirement 12.5 — отзыв в статусе pending скрыт от других через
     * scope `approved()` (выборка для Storefront).
     */
    public function test_pending_review_is_not_returned_by_approved_scope(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        (new ReviewService())->submit($user, [
            'kind'       => Review::KIND_PRODUCT,
            'product_id' => $product->id,
            'rating'     => 4,
            'text'       => 'Качественная сборка, доставили вовремя.',
        ]);

        $this->assertSame(0, Review::query()->approved()->count());
        $this->assertSame(1, Review::query()->forProduct($product->id)->count());
    }

    /**
     * Requirement 12.4 — rating=0 вне диапазона 1..5: валидация отклоняется
     * с per-field сообщением для поля `rating`.
     */
    public function test_validation_fails_when_rating_is_zero(): void
    {
        $product = Product::factory()->create();

        $validator = Validator::make(
            [
                'kind'       => Review::KIND_PRODUCT,
                'product_id' => $product->id,
                'rating'     => 0,
                'text'       => 'Текст отзыва длиной более десяти символов.',
            ],
            (new ReviewFormRequest())->rules(),
            (new ReviewFormRequest())->messages(),
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('rating', $validator->errors()->messages());
        $this->assertSame(0, Review::query()->count());
    }

    /**
     * Requirement 12.4 — текст короче 10 символов: валидация отклоняется
     * с per-field сообщением для поля `text`.
     */
    public function test_validation_fails_when_text_is_shorter_than_ten_chars(): void
    {
        $product = Product::factory()->create();

        $validator = Validator::make(
            [
                'kind'       => Review::KIND_PRODUCT,
                'product_id' => $product->id,
                'rating'     => 5,
                // ровно 9 символов — должно отклоняться (требуется ≥10).
                'text'       => 'девятьшт.',
            ],
            (new ReviewFormRequest())->rules(),
            (new ReviewFormRequest())->messages(),
        );

        $this->assertSame(9, mb_strlen('девятьшт.'));
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('text', $validator->errors()->messages());
        $this->assertSame(0, Review::query()->count());
    }

    /**
     * Requirement 12.3 — для kind=product поле product_id обязательно.
     * При его отсутствии валидация отклоняется с per-field ошибкой.
     */
    public function test_validation_fails_when_kind_is_product_without_product_id(): void
    {
        $validator = Validator::make(
            [
                'kind'   => Review::KIND_PRODUCT,
                'rating' => 5,
                'text'   => 'Хороший товар, всё понравилось.',
                // product_id отсутствует
            ],
            (new ReviewFormRequest())->rules(),
            (new ReviewFormRequest())->messages(),
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('product_id', $validator->errors()->messages());
        $this->assertSame(0, Review::query()->count());
    }
}
