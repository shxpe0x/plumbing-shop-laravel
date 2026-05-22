<?php

namespace App\Modules\Content\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Page — статическая страница сайта (О нас, Доставка и оплата,
 * Гарантия и возврат, Контакты).
 *
 * Schema (см. миграцию 2025_01_15_000013_create_pages_table.php):
 * - slug UNIQUE (≤100, [a-z0-9-])
 * - title (1..200)
 * - body MEDIUMTEXT (≤50 000)
 * - meta_title (30..60, NULLable)
 * - meta_description (70..160, NULLable)
 * - is_published BOOL
 *
 * Requirements: 11.1, 11.2, 11.3, 11.4, 15.1, 15.2, 21.1
 *
 * @property int         $id
 * @property string      $slug
 * @property string      $title
 * @property string      $body
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property bool        $is_published
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Page extends Model
{
    use HasFactory;

    protected $table = 'pages';

    /** @var list<string> */
    protected $fillable = [
        'slug',
        'title',
        'body',
        'meta_title',
        'meta_description',
        'is_published',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_published' => 'boolean',
    ];

    /**
     * История версий страницы (предпросмотр до публикации, Requirement 15.1).
     * Сортировка от новых к старым по created_at.
     *
     * @return HasMany<PageVersion>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(PageVersion::class, 'page_id')
            ->orderByDesc('created_at');
    }

    /**
     * Только опубликованные страницы.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }
}
