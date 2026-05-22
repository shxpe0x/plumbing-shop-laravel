<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

/**
 * Запись просмотра страницы.
 *
 * Источник данных для отчёта посещаемости (Requirement 17.2):
 * уникальные посетители = distinct(session_id), просмотры страниц,
 * среднее время сессии = разница между последним и первым viewed_at в рамках session_id.
 *
 * @property int         $id
 * @property string      $path
 * @property int|null    $user_id
 * @property string      $ip_hash
 * @property \Illuminate\Support\Carbon $viewed_at
 * @property string      $session_id
 */
final class PageView extends Model
{
    protected $table = 'page_views';

    /**
     * created_at/updated_at не используются — для производительности
     * хранится только viewed_at, который проставляется на стороне приложения.
     */
    public $timestamps = false;

    protected $fillable = [
        'path',
        'user_id',
        'ip_hash',
        'viewed_at',
        'session_id',
    ];

    protected $casts = [
        'viewed_at' => 'datetime',
        'user_id'   => 'integer',
    ];

    /**
     * Связь с пользователем (NULL для гостей).
     *
     * @return BelongsTo<User, self>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
