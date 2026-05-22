<?php

declare(strict_types=1);

namespace App\Modules\Order\Models;

use App\Models\User;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Order — заявка на покупку, оформленная Customer.
 *
 * Поля и ограничения соответствуют Requirements 6.1, 6.2, 6.5, 8.2, 14.2, 14.8:
 *  - `number` уникален, формат `YYYYMMDD-XXXXXX` — см. {@see self::generateNumber()}.
 *  - Контактные данные и адрес зафиксированы как snapshot (изменения профиля
 *    после оформления не должны искажать историю заказа).
 *  - `subtotal` и `total` хранятся в DECIMAL(12,2); инвариант
 *    `total = Σ order_items.line_total` поддерживается {@see self::recalcTotal()}.
 *  - `status` принимает одно из шести значений (см. STATUS_* константы);
 *    конечный автомат переходов реализуется в OrderService (задача 7.3).
 *
 * @property int                        $id
 * @property string                     $number
 * @property int|null                   $user_id
 * @property string                     $full_name
 * @property string                     $email
 * @property string                     $phone
 * @property string                     $address
 * @property string                     $payment_method
 * @property string|null                $comment
 * @property string                     $subtotal
 * @property string                     $total
 * @property string                     $status
 * @property Carbon                     $placed_at
 * @property Carbon                     $created_at
 * @property Carbon                     $updated_at
 */
class Order extends Model
{
    use HasFactory;

    // ---- Order_Status (Requirements 8.2, 14.2) -----------------------------

    public const STATUS_NEW = 'new';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Статусы, из которых Customer может отменить заказ самостоятельно
     * (Requirement 8.3). Из остальных — отказ с сообщением «Заказ уже передан
     * в доставку» (Requirement 8.4).
     *
     * @var list<string>
     */
    public const CANCELLABLE_BY_CUSTOMER = [
        self::STATUS_NEW,
        self::STATUS_PROCESSING,
    ];

    public const PAYMENT_ONLINE = 'online';
    public const PAYMENT_ON_DELIVERY = 'on_delivery';

    protected $table = 'orders';

    /** @var list<string> */
    protected $fillable = [
        'number',
        'user_id',
        'full_name',
        'email',
        'phone',
        'address',
        'payment_method',
        'comment',
        'subtotal',
        'total',
        'status',
        'placed_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'subtotal'  => 'decimal:2',
        'total'     => 'decimal:2',
        'placed_at' => 'datetime',
    ];

    // ---- Relations ---------------------------------------------------------

    /**
     * Автор заказа. NULL для гостевых заказов (Requirement 6.1 — оформление
     * допускается без обязательной регистрации).
     *
     * @return BelongsTo<User, Order>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Позиции заказа.
     *
     * @return HasMany<OrderItem>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    /**
     * История переходов статусов заказа (Requirement 14.3),
     * упорядоченная по убыванию `at` — самые свежие переходы сверху.
     *
     * @return HasMany<OrderStatusHistory>
     */
    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id')
            ->orderByDesc('at');
    }

    // ---- Scopes ------------------------------------------------------------

    /**
     * Заказы конкретного Registered_User (Requirement 8.1).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Заказы с заданным статусом (для фильтров Admin_Panel — Requirement 14.1).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    // ---- Domain helpers ----------------------------------------------------

    /**
     * Пересчитывает {@see self::$total} как сумму `line_total` всех позиций
     * и сохраняет модель. Поддерживает инвариант
     * `orders.total = Σ order_items.line_total` (Requirement 14.8).
     *
     * Сумму позиций считаем на стороне БД, чтобы избежать накопления ошибок
     * округления при работе с decimal-строками в PHP.
     */
    public function recalcTotal(): void
    {
        $sum = $this->items()->sum('line_total');

        // `decimal:2` cast Eloquent примет строку с двумя знаками — нормализуем
        // через number_format, чтобы независимо от драйвера БД сумма
        // сохранялась как «0.00», «12.00», «199.99» и т.п.
        $this->total = number_format((float) $sum, 2, '.', '');
        $this->save();
    }

    /**
     * Генерирует номер заказа в формате `YYYYMMDD-XXXXXX` (Requirement 6.5).
     *
     * Случайная часть — 6-значное число с ведущими нулями. Уникальность
     * обеспечивает UNIQUE-индекс на `orders.number`; при коллизии вызывающий
     * код должен выполнить повторную попытку (см. OrderService::place,
     * задача 7.2).
     */
    public static function generateNumber(?Carbon $date = null): string
    {
        $date ??= Carbon::now();

        return sprintf(
            '%s-%06d',
            $date->format('Ymd'),
            mt_rand(0, 999_999)
        );
    }

    protected static function newFactory(): Factory
    {
        return OrderFactory::new();
    }
}
