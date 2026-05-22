<?php

declare(strict_types=1);

namespace App\Modules\Cart\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Cart — корзина покупок.
 *
 * Schema (migration 2025_01_15_000007_create_carts_table.php):
 *  - id
 *  - user_id FK → users.id (NULL для гостей)
 *  - session_id (NULL для авторизованных, иначе UUID гостевой сессии)
 *  - timestamps
 *
 * Контракт владения (взаимоисключающий, на уровне сервиса):
 *  - Registered_User: user_id IS NOT NULL, session_id IS NULL.
 *  - Guest:           user_id IS NULL,    session_id IS NOT NULL.
 *
 * TTL:
 *  - Registered_User cart хранится в БД ≥ 30 дней с момента последнего изменения
 *    (Requirement 5.7).
 *  - Гостевая корзина живёт в течение сессии браузера (Requirement 5.8); серверная
 *    запись чистится фоновой задачей при истечении session lifetime.
 *
 * @property int                                $id
 * @property int|null                           $user_id
 * @property string|null                        $session_id
 * @property Carbon                             $created_at
 * @property Carbon                             $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, CartItem> $items
 */
class Cart extends Model
{
    use HasFactory;

    protected $table = 'carts';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'session_id',
    ];

    /**
     * Владелец корзины (если авторизован).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Позиции корзины (Requirement 5.1).
     *
     * @return HasMany<CartItem>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class, 'cart_id');
    }

    /**
     * Итоговая сумма корзины: Σ qty * unit_price_snapshot (Requirement 5.1).
     *
     * Возвращается строкой, чтобы не терять точность DECIMAL(10,2);
     * у позиции снимок цены — `decimal:2`-cast, а qty — целое.
     */
    public function subtotal(): string
    {
        $sum = '0.00';
        foreach ($this->items as $item) {
            $sum = bcadd($sum, $item->lineTotal(), 2);
        }

        return $sum;
    }

    /**
     * Принадлежит гостю.
     */
    public function isGuest(): bool
    {
        return $this->user_id === null && $this->session_id !== null;
    }

    /**
     * Принадлежит авторизованному пользователю.
     */
    public function isOwnedByUser(): bool
    {
        return $this->user_id !== null;
    }

    /**
     * @param Builder<Cart> $query
     * @return Builder<Cart>
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId)->whereNull('session_id');
    }

    /**
     * @param Builder<Cart> $query
     * @return Builder<Cart>
     */
    public function scopeForSession(Builder $query, string $sessionId): Builder
    {
        return $query->where('session_id', $sessionId)->whereNull('user_id');
    }
}
