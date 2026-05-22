<?php

declare(strict_types=1);

namespace App\Modules\Order\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * OrderStatusHistory — запись об одном переходе статуса заказа
 * (Requirements 14.3, 14.4).
 *
 * Запись добавляется только при УСПЕШНОМ переходе. Отказ перехода (например,
 * клиент пытается отменить отправленный заказ — Requirement 8.4) НЕ должен
 * создавать строку в истории — это обеспечивается на уровне OrderService.
 *
 * Таблица не использует `created_at`/`updated_at`: момент перехода фиксируется
 * только полем `at`.
 *
 * @property int         $id
 * @property int         $order_id
 * @property int|null    $actor_id
 * @property string|null $from_status
 * @property string      $to_status
 * @property Carbon      $at
 */
class OrderStatusHistory extends Model
{
    use HasFactory;

    protected $table = 'order_status_history';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'order_id',
        'actor_id',
        'from_status',
        'to_status',
        'at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'at' => 'datetime',
    ];

    /**
     * Заказ, к которому относится запись истории.
     *
     * @return BelongsTo<Order, OrderStatusHistory>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Пользователь, инициировавший переход. NULL, если переход выполнила
     * автоматика (например, фоновое задание) либо учётная запись актора была
     * удалена после фиксации записи.
     *
     * @return BelongsTo<User, OrderStatusHistory>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
