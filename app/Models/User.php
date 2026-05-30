<?php

namespace App\Models;

use App\Modules\Auth\Models\AuthToken;
use App\Modules\Auth\Models\LoginAttempt;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Eloquent model for `users` (Auth_Module / Account_Module).
 *
 * Schema (see migration 0001_01_01_000000_create_users_table.php):
 * - email UNIQUE NOT NULL (5..254)
 * - password (bcrypt hash, cost 12 — BCRYPT_ROUNDS=12 in .env)
 * - full_name (2..150 при регистрации, 2..100 при сохранении профиля — валидация контекстная)
 * - phone (+7XXXXXXXXXX, 10..15 цифр)
 * - role ENUM('customer','content_manager','administrator')
 * - status ENUM('pending','active','deactivated')
 *
 * Requirements: 7.1, 7.2, 7.3, 7.4, 8.7, 18.2, 18.3, 18.6, 20.1
 *
 * @property int                                $id
 * @property string                             $email
 * @property string                             $password
 * @property string                             $full_name
 * @property string|null                        $phone
 * @property string                             $role
 * @property string                             $status
 * @property \Illuminate\Support\Carbon|null    $email_verified_at
 * @property bool                               $subscribed_to_news
 * @property string|null                        $address
 * @property \Illuminate\Support\Carbon|null    $last_login_at
 */
class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_CONTENT_MANAGER = 'content_manager';
    public const ROLE_ADMINISTRATOR = 'administrator';

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_DEACTIVATED = 'deactivated';

    /**
     * Поля, разрешённые для mass-assignment.
     *
     * ВАЖНО: `role` и `status` намеренно ИСКЛЮЧЕНЫ. Их меняет только
     * {@see \App\Modules\Auth\Services\RoleService} / {@see \App\Modules\Auth\Services\AuthService}
     * через прямую запись в свойство модели. Это снимает риск
     * privilege-escalation через `User::create($request->all())`
     * или `$user->fill($request->all())` (mass assignment).
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'full_name',
        'email',
        'password',
        'phone',
        'email_verified_at',
        'subscribed_to_news',
        'address',
        'last_login_at',
        'birthday',
        'gender',
        'city',
        'notes',
    ];

    /**
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'subscribed_to_news' => 'boolean',
            'birthday' => 'date',
            'password' => 'hashed',
        ];
    }

    // ---- Role / status helpers (Requirements 18.2, 18.5, 18.6) -------------

    public function isAdministrator(): bool
    {
        return $this->role === self::ROLE_ADMINISTRATOR;
    }

    public function isContentManager(): bool
    {
        return $this->role === self::ROLE_CONTENT_MANAGER;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isDeactivated(): bool
    {
        return $this->status === self::STATUS_DEACTIVATED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    // ---- Relations ---------------------------------------------------------

    /**
     * @return HasMany<AuthToken>
     */
    public function authTokens(): HasMany
    {
        return $this->hasMany(AuthToken::class);
    }

    /**
     * @return HasMany<LoginAttempt>
     */
    public function loginAttempts(): HasMany
    {
        return $this->hasMany(LoginAttempt::class, 'email', 'email');
    }
}
