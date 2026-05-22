<?php

declare(strict_types=1);

namespace App\Modules\Review\Models;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use Database\Factories\ReviewFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Review — отзыв о товаре или о магазине (Review_Module).
 *
 * Соответствует таблице `reviews` (миграция 2025_01_15_000012):
 *  - kind ENUM('product','shop')                 — тип отзыва;
 *  - product_id FK NULL                          — заполняется только для kind='product';
 *  - user_id FK                                  — автор отзыва (Registered_User);
 *  - rating TINYINT (1..5, CHECK)                — целочисленная оценка (Requirement 12.3, 12.4);
 *  - text TEXT                                   — текст отзыва 10..2000 символов
 *                                                  (валидация в {@see \App\Modules\Review\Http\Requests\ReviewFormRequest});
 *  - status ENUM(pending|approved|rejected|deleted) — модерация;
 *  - rejection_reason (5..500, NULL если не отклонён) — причина отклонения (Requirement 12.7);
 *  - created_at, updated_at.
 *
 * Покрытие требований:
 *  - 12.1 — список одобренных отзывов (см. {@see self::scopeApproved()},
 *           {@see self::scopeForProduct()});
 *  - 12.5 — новый отзыв сохраняется со статусом «pending» и скрыт от других
 *           Customer до одобрения (значение по умолчанию обеспечивается на
 *           уровне миграции, а сервисный слой явно использует STATUS_PENDING).
 *
 * @property int                              $id
 * @property string                           $kind
 * @property int|null                         $product_id
 * @property int                              $user_id
 * @property int                              $rating
 * @property string                           $text
 * @property string                           $status
 * @property string|null                      $rejection_reason
 * @property \Illuminate\Support\Carbon|null  $created_at
 * @property \Illuminate\Support\Carbon|null  $updated_at
 */
class Review extends Model
{
    use HasFactory;

    /** Тип отзыва — отзыв о конкретном товаре. */
    public const KIND_PRODUCT = 'product';

    /** Тип отзыва — отзыв о магазине в целом. */
    public const KIND_SHOP = 'shop';

    /** Отзыв на модерации, не виден другим Customer (Requirement 12.5). */
    public const STATUS_PENDING = 'pending';

    /** Отзыв одобрен Content_Manager и публикуется в списке (Requirement 12.6). */
    public const STATUS_APPROVED = 'approved';

    /** Отзыв отклонён модератором; задаётся rejection_reason (Requirement 12.7). */
    public const STATUS_REJECTED = 'rejected';

    /** Отзыв логически удалён модератором (Requirement 15.6). */
    public const STATUS_DELETED = 'deleted';

    protected $table = 'reviews';

    /** @var list<string> */
    protected $fillable = [
        'kind',
        'product_id',
        'user_id',
        'rating',
        'text',
        'status',
        'rejection_reason',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'rating' => 'integer',
    ];

    /**
     * Автор отзыва (Registered_User, Requirement 12.2).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Товар, к которому относится отзыв; `null` для kind='shop'
     * (Requirement 12.1, 15.6).
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Только одобренные отзывы — публичная выборка для Storefront
     * (Requirement 12.1).
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * Отзывы конкретного товара (Requirement 12.1).
     */
    public function scopeForProduct(Builder $query, int $productId): Builder
    {
        return $query->where('kind', self::KIND_PRODUCT)
            ->where('product_id', $productId);
    }

    /**
     * Явно указываем фабрику, т.к. модель находится в нестандартном
     * namespace `App\Modules\Review\Models`.
     */
    protected static function newFactory(): Factory
    {
        return ReviewFactory::new();
    }
}
