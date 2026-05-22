<?php

declare(strict_types=1);

namespace App\Modules\Order\Models;

use App\Modules\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * OrderItem — позиция заказа.
 *
 * `name_snapshot`/`sku_snapshot`/`unit_price` фиксируются в момент оформления
 * заказа (Requirement 14.8 — состав показывается как был на момент покупки,
 * даже если товар позже переименован, переоценён или удалён).
 *
 * Инвариант: `line_total = unit_price * qty` — поддерживается на уровне
 * OrderService при создании позиции; модель просто хранит значение.
 *
 * @property int    $id
 * @property int    $order_id
 * @property int    $product_id
 * @property string $name_snapshot
 * @property string $sku_snapshot
 * @property string $unit_price
 * @property int    $qty
 * @property string $line_total
 */
class OrderItem extends Model
{
    use HasFactory;

    protected $table = 'order_items';

    /** @var list<string> */
    protected $fillable = [
        'order_id',
        'product_id',
        'name_snapshot',
        'sku_snapshot',
        'unit_price',
        'qty',
        'line_total',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'unit_price' => 'decimal:2',
        'line_total' => 'decimal:2',
        'qty'        => 'integer',
    ];

    /**
     * Заказ, которому принадлежит позиция.
     *
     * @return BelongsTo<Order, OrderItem>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Связанный товар (на момент текущего состояния каталога — может быть
     * изменён или скрыт; для отображения используются `*_snapshot` поля).
     *
     * @return BelongsTo<Product, OrderItem>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
