<?php

namespace App\Modules\Content\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * PageVersion — снимок тела страницы для предпросмотра до публикации
 * (Requirement 15.1). Каждая правка Content_Manager сохраняется отдельной
 * записью с привязкой к редактору.
 *
 * Schema (см. миграцию 2025_01_15_000014_create_page_versions_table.php):
 * - page_id FK → pages.id (cascadeOnDelete)
 * - body MEDIUMTEXT
 * - created_by FK → users.id (nullOnDelete) — автор правки
 *
 * Requirements: 15.1
 *
 * @property int         $id
 * @property int         $page_id
 * @property string      $body
 * @property int|null    $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PageVersion extends Model
{
    use HasFactory;

    protected $table = 'page_versions';

    /** @var list<string> */
    protected $fillable = [
        'page_id',
        'body',
        'created_by',
    ];

    /**
     * Страница, к которой относится версия.
     *
     * @return BelongsTo<Page, PageVersion>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    /**
     * Автор правки (Content_Manager). NULL, если пользователь удалён.
     *
     * @return BelongsTo<User, PageVersion>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
