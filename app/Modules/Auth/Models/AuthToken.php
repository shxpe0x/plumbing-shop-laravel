<?php

namespace App\Modules\Auth\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Token for one-time auth flows (email verification, password reset).
 *
 * Schema (migration 2025_01_15_000024_create_auth_tokens_table.php):
 *  - kind ENUM('email_verify','password_reset')
 *  - token UNIQUE
 *  - expires_at, used_at, timestamps
 *
 * Requirements: 7.5, 7.8, 7.9
 *
 * @property int                              $id
 * @property int                              $user_id
 * @property string                           $kind
 * @property string                           $token
 * @property \Illuminate\Support\Carbon       $expires_at
 * @property \Illuminate\Support\Carbon|null  $used_at
 */
class AuthToken extends Model
{
    public const KIND_EMAIL_VERIFY = 'email_verify';
    public const KIND_PASSWORD_RESET = 'password_reset';

    protected $table = 'auth_tokens';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'kind',
        'token',
        'expires_at',
        'used_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, AuthToken>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Token is "valid" iff not expired AND not yet used (one-time).
     * Requirement 7.9.
     *
     * @param  Builder<AuthToken>  $query
     * @return Builder<AuthToken>
     */
    public function scopeValid(Builder $query): Builder
    {
        return $query
            ->where('expires_at', '>', now())
            ->whereNull('used_at');
    }

    public function isValid(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
