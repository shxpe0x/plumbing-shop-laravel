<?php

namespace App\Modules\Catalog\Models;

use Database\Factories\BannerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Banner — баннер главной страницы.
 * 1..5 опубликованных баннеров отображаются на главной (Requirement 1.1);
 * публикация / снятие применяется на Storefront ≤ 60 сек
 * (Requirements 1.3, 1.6).
 *
 * @property int         $id
 * @property string      $title
 * @property string|null $subtitle
 * @property string      $image_path
 * @property string|null $link_url
 * @property int         $position
 * @property bool        $is_published
 * @property Carbon|null $published_at
 */
class Banner extends Model
{
    use HasFactory;

    protected $table = 'banners';

    /** @var list<string> */
    protected $fillable = [
        'title',
        'subtitle',
        'image_path',
        'link_url',
        'position',
        'is_published',
        'published_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'position'     => 'integer',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    /**
     * Только опубликованные баннеры.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    protected static function newFactory(): Factory
    {
        return BannerFactory::new();
    }
}
