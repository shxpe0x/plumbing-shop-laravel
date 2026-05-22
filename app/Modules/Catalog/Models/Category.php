<?php

namespace App\Modules\Catalog\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Category — узел иерархии каталога. Корневые категории имеют parent_id = null
 * (8 категорий верхнего уровня по Requirement 3.1), подкатегории ссылаются
 * на родителя (Requirement 3.2). Уникальность slug и пары (parent_id, name)
 * закреплена на уровне миграции (Requirement 13.7).
 *
 * @property int         $id
 * @property int|null    $parent_id
 * @property string      $name
 * @property string      $slug
 * @property int         $position
 */
class Category extends Model
{
    use HasFactory;

    protected $table = 'categories';

    /** @var list<string> */
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'image_url',
        'position',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'parent_id' => 'integer',
        'position'  => 'integer',
    ];

    /**
     * Родительская категория (null для верхнего уровня).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Дочерние категории (подкатегории), отсортированные по position.
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    /**
     * Товары, у которых данная категория задана как основная (category_id).
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    /**
     * Категории верхнего уровня (parent_id IS NULL).
     */
    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Сортировка по полю position по возрастанию.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position');
    }

    /**
     * Модели вынесены в `App\Modules\Catalog\Models`, поэтому стандартный
     * резолвер `Database\Factories\Modules\Catalog\Models\CategoryFactory`
     * не находит фабрику. Явно указываем класс фабрики.
     */
    protected static function newFactory(): Factory
    {
        return CategoryFactory::new();
    }
}
