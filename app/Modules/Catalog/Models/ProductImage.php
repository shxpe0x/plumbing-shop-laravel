<?php

namespace App\Modules\Catalog\Models;

use Database\Factories\ProductImageFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ProductImage — фото товара.
 * Ограничения по формату/размеру/разрешению валидируются на уровне
 * приложения (Requirements 13.2 / 13.3 / 20.7).
 *
 * @property int    $id
 * @property int    $product_id
 * @property string $path
 * @property string $alt
 * @property int    $position
 */
class ProductImage extends Model
{
    use HasFactory;

    protected $table = 'product_images';

    /** @var list<string> */
    protected $fillable = [
        'product_id',
        'path',
        'external_url',
        'alt',
        'position',
        'mime',
        'width',
        'height',
        'bytes',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'product_id' => 'integer',
        'position'   => 'integer',
    ];

    /**
     * Товар, которому принадлежит изображение.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    protected static function newFactory(): Factory
    {
        return ProductImageFactory::new();
    }
}
