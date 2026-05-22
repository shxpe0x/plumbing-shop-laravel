<?php

declare(strict_types=1);

namespace App\Modules\Cart\Models;

use App\Modules\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * CartItem — позиция корзины.
 *
 * Schema (migration 2025_01_15_000008_create_cart_items_table.php):
 *  - id
 *  - cart_id FK → carts.id
 *  - product_id FK → products.id
 *  - qty SMALLINT (1..99 — Requirement 5.1; диапазон валидируется в сервисе)
 *  - unit_price_snapshot DECIMAL(10,2) — снимок цены товара на момент добавления.
 *    Снимок гарантирует, что итог корзины не изменится, даже если цена товара
 *    позднее обновится (это поведение нужно для CartService::add).
 *  - UNIQUE (cart_id, product_id) — один товар = одна строка в корзине.
 *
 * @property int          $id
 * @property int          $cart_id
 * @property int          $product_id
 * @property int          $qty
 * @property string       $unit_price_snapshot
 * @property Carbon       $created_at
 * @property Carbon       $updated_at
 * @property-read Cart    $cart
 * @property-read Product $product
 */
class CartItem extends Model
{
    use HasFactory;

    protected $table = 'cart_items';

    /** @var list<string> */
    protected $fillable = [
        'cart_id',
        'product_id',
        'qty',
        'unit_price_snapshot',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'qty'                 => 'integer',
        'unit_price_snapshot' => 'decimal:2',
    ];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class, 'cart_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Сумма позиции = qty * unit_price_snapshot, точно до копейки.
     * Использует bcmul, чтобы не терять точность на DECIMAL(10,2).
     */
    public function lineTotal(): string
    {
        return bcmul((string) $this->qty, (string) $this->unit_price_snapshot, 2);
    }
}
