<?php

declare(strict_types=1);

namespace App\Modules\Notification\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model for the `notifications` audit table.
 *
 * The table records every email/SMS dispatch produced by
 * {@see \App\Modules\Notification\Services\NotificationDispatcher} alongside
 * its lifecycle (queued → sent | failed) and retry metadata. The model is
 * intentionally read/write thin: jobs update `attempts`, `last_attempt_at`,
 * `last_error` and `status` directly during their handler.
 *
 * Schema: see migration `2025_01_15_000019_create_notifications_table.php`.
 *
 * Validates: Requirements 6.7, 6.8, 14.5, 14.6, 14.7.
 */
class Notification extends Model
{
    protected $table = 'notifications';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'kind',
        'to',
        'template',
        'payload',
        'target',
        'target_id',
        'status',
        'attempts',
        'last_attempt_at',
        'last_error',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempts' => 'integer',
            'target_id' => 'integer',
            'last_attempt_at' => 'datetime',
        ];
    }

    /**
     * Scope: only successfully delivered notifications.
     */
    public function scopeSent(Builder $query): Builder
    {
        return $query->where('status', 'sent');
    }
}
