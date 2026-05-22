<?php

namespace App\Modules\Auth\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Audit row for each login attempt (success or failure), used by login throttling.
 *
 * Schema (migration 2025_01_15_000025_create_login_attempts_table.php):
 *  - ip (45), email (254), success BOOL, attempted_at TIMESTAMP
 *  - indexes: (ip, attempted_at), (email, attempted_at)
 *
 * Requirements: 7.10, 20.9
 *
 * @property int                          $id
 * @property string                       $ip
 * @property string                       $email
 * @property bool                         $success
 * @property \Illuminate\Support\Carbon   $attempted_at
 */
class LoginAttempt extends Model
{
    protected $table = 'login_attempts';

    /** Migration only defines `attempted_at`; no created_at/updated_at columns. */
    public $timestamps = false;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'ip',
        'email',
        'success',
        'attempted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'success' => 'boolean',
            'attempted_at' => 'datetime',
        ];
    }

    /**
     * Attempts that failed — used for throttling counts (7.10, 20.9).
     *
     * @param  Builder<LoginAttempt>  $query
     * @return Builder<LoginAttempt>
     */
    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('success', false);
    }

    /**
     * @param  Builder<LoginAttempt>  $query
     * @return Builder<LoginAttempt>
     */
    public function scopeSinceMinutes(Builder $query, int $minutes): Builder
    {
        return $query->where('attempted_at', '>=', now()->subMinutes($minutes));
    }
}
