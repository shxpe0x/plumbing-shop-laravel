<?php

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ProductAttr — характеристика товара (пара «название-значение»).
 * Уникальность пары (product_id, name) закреплена на уровне миграции;
 * лимит до 50 строк на товар проверяется приложением (Requirement 13.4).
 *
 * @property int    $id
 * @property int    $product_id
 * @property string $name
 * @property string $value
 */
class ProductAttr extends Model
{
    use HasFactory;

    protected $table = 'product_attrs';

    /** @var list<string> */
    protected $fillable = [
        'product_id',
        'name',
        'value',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'product_id' => 'integer',
    ];

    /**
     * Товар, к которому относится характеристика.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
