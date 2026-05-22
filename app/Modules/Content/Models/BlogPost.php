<?php

namespace App\Modules\Content\Models;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use Database\Factories\BlogPostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * BlogPost — статья блога Storefront (Requirements 11.7, 11.8, 15.3).
 *
 * Schema (см. миграцию 2025_01_15_000015_create_blog_posts_table.php):
 * - title (1..200)
 * - slug UNIQUE
 * - body MEDIUMTEXT (≤50 000)
 * - category ENUM('choice','installation','care','repair','comparison')
 * - author_id FK → users.id (nullOnDelete)
 * - is_published BOOL
 * - published_at TIMESTAMP NULL
 *
 * Связанные товары (0..6) — pivot `blog_post_products` (Requirement 11.8).
 * Лимит 6 на статью обеспечивается на уровне сервиса/валидации; модель
 * предоставляет только связь.
 *
 * @property int         $id
 * @property string      $title
 * @property string      $slug
 * @property string      $body
 * @property string      $category
 * @property int|null    $author_id
 * @property bool        $is_published
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class BlogPost extends Model
{
    use HasFactory;

    public const CATEGORY_CHOICE = 'choice';
    public const CATEGORY_INSTALLATION = 'installation';
    public const CATEGORY_CARE = 'care';
    public const CATEGORY_REPAIR = 'repair';
    public const CATEGORY_COMPARISON = 'comparison';

    /**
     * Допустимый набор категорий блога (Requirement 11.7).
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        self::CATEGORY_CHOICE,
        self::CATEGORY_INSTALLATION,
        self::CATEGORY_CARE,
        self::CATEGORY_REPAIR,
        self::CATEGORY_COMPARISON,
    ];

    protected $table = 'blog_posts';

    /** @var list<string> */
    protected $fillable = [
        'title',
        'slug',
        'body',
        'cover_image_url',
        'category',
        'author_id',
        'is_published',
        'published_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    /**
     * Автор статьи (Content_Manager). NULL, если пользователь удалён.
     *
     * @return BelongsTo<User, BlogPost>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Связанные товары (0..6) — Requirement 11.8. Сортировка по позиции в pivot.
     *
     * @return BelongsToMany<Product>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'blog_post_products',
            'post_id',
            'product_id'
        )
            ->withPivot('position')
            ->orderBy('blog_post_products.position');
    }

    /**
     * Опубликованные статьи: is_published = true и published_at ≤ now,
     * сортировка от новых к старым (Requirement 11.7).
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where('published_at', '<=', Carbon::now())
            ->orderByDesc('published_at');
    }

    protected static function newFactory(): Factory
    {
        return BlogPostFactory::new();
    }
}
