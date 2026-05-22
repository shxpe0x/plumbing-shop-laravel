<?php

namespace App\Modules\Catalog\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Product — товарная единица каталога.
 * Поля и ограничения соответствуют Requirement 13.4; уникальность sku
 * закреплена на уровне миграции (Requirement 13.6).
 *
 * @property int         $id
 * @property string      $sku
 * @property string      $name
 * @property string      $brand
 * @property string      $slug
 * @property string|null $description
 * @property string      $price
 * @property int         $stock
 * @property int         $category_id
 * @property int|null    $subcategory_id
 * @property string|null $material
 * @property string|null $color
 * @property string|null $install_type
 * @property string      $availability
 * @property bool        $is_published
 * @property Carbon|null $published_at
 */
class Product extends Model
{
    use HasFactory;

    protected $table = 'products';

    /** @var list<string> */
    protected $fillable = [
        'sku',
        'name',
        'brand',
        'slug',
        'description',
        'price',
        'stock',
        'category_id',
        'subcategory_id',
        'material',
        'color',
        'install_type',
        'availability',
        'is_published',
        'published_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'price'        => 'decimal:2',
        'stock'        => 'integer',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    /**
     * Основная категория товара (Requirement 13.4).
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Подкатегория товара (Requirement 13.4, опциональная).
     */
    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    /**
     * Изображения товара, отсортированные по position (Requirement 4.1).
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id')->orderBy('position');
    }

    /**
     * Характеристики «название-значение» (Requirement 13.4).
     */
    public function attrs(): HasMany
    {
        return $this->hasMany(ProductAttr::class, 'product_id');
    }

    /**
     * Текущая активная акция: опубликована и now() ∈ [starts_at, ends_at].
     */
    public function activePromotion(): HasOne
    {
        $now = Carbon::now();

        return $this->hasOne(Promotion::class, 'product_id')
            ->where('is_published', true)
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now);
    }

    /**
     * Только опубликованные товары.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * Модели вынесены в `App\Modules\Catalog\Models`, поэтому стандартный
     * резолвер `Database\Factories\Modules\Catalog\Models\ProductFactory`
     * не находит фабрику. Явно указываем класс фабрики.
     */
    protected static function newFactory(): Factory
    {
        return ProductFactory::new();
    }

    /**
     * Товары с положительным остатком (Requirement 4.2).
     */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock', '>', 0);
    }
}
