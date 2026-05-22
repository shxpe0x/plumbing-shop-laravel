<?php

namespace App\Modules\Catalog\Models;

use Database\Factories\PromotionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Promotion — акция или «товар дня» с скидкой в процентах ИЛИ фикс. сумме.
 * Инвариант ends_at > starts_at закреплён CHECK-констрейнтом миграции
 * (Requirement 13.10). Опубликованная активная акция применяется к цене
 * через {@see self::apply()}.
 *
 * @property int         $id
 * @property int|null    $product_id
 * @property string      $kind                discount kind: temporary|daily
 * @property int|null    $discount_percent    1..99 (XOR с discount_fixed)
 * @property string|null $discount_fixed      0.01..price (XOR с discount_percent)
 * @property Carbon      $starts_at
 * @property Carbon      $ends_at
 * @property bool        $is_published
 */
class Promotion extends Model
{
    use HasFactory;

    protected $table = 'promotions';

    /** @var list<string> */
    protected $fillable = [
        'product_id',
        'kind',
        'discount_percent',
        'discount_fixed',
        'starts_at',
        'ends_at',
        'is_published',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'product_id'       => 'integer',
        'discount_percent' => 'integer',
        'starts_at'        => 'datetime',
        'ends_at'          => 'datetime',
        'is_published'     => 'boolean',
    ];

    /**
     * Товар, на который распространяется акция (NULL — глобальная акция).
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Активные акции: опубликованы и now() ∈ [starts_at, ends_at].
     */
    public function scopeActive(Builder $query): Builder
    {
        $now = Carbon::now();

        return $query
            ->where('is_published', true)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now);
    }

    /**
     * Применить скидку к исходной цене.
     *
     * Если задан discount_percent — снижаем на процент;
     * иначе если задан discount_fixed — вычитаем фикс. сумму.
     * Результат не может быть отрицательным.
     */
    public function apply(float $price): float
    {
        if ($this->discount_percent !== null) {
            $factor = (100 - (int) $this->discount_percent) / 100;
            return max(0.0, round($price * $factor, 2));
        }

        if ($this->discount_fixed !== null) {
            return max(0.0, round($price - (float) $this->discount_fixed, 2));
        }

        return $price;
    }

    protected static function newFactory(): Factory
    {
        return PromotionFactory::new();
    }
}
