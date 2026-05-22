<?php

namespace App\Modules\AdminPanel\Models;

use Database\Factories\DeliveryRegionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Delivery region with a per-region tariff (Requirement 16.6).
 *
 * Up to 1000 rows are supported; the tariff is a decimal in [0; 1 000 000]
 * with two-digit precision. The active scope filters out disabled regions
 * for storefront consumption.
 *
 * Validates: Requirements 16.1, 16.6.
 */
class DeliveryRegion extends Model
{
    use HasFactory;

    protected $table = 'delivery_regions';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'tariff',
        'delivery_days_min',
        'delivery_days_max',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tariff' => 'decimal:2',
            'delivery_days_min' => 'integer',
            'delivery_days_max' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Restrict the query to active regions (visible on the storefront).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Явно указываем фабрику — модель в нестандартном namespace.
     */
    protected static function newFactory(): Factory
    {
        return DeliveryRegionFactory::new();
    }
}
