<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\AdminPanel\Models\DeliveryRegion;
use Illuminate\Database\Seeder;

/**
 * DeliveryRegionSeeder — 12 регионов доставки с тарифами и сроками.
 *
 * Идемпотентен: использует updateOrCreate по полю `name`.
 */
final class DeliveryRegionSeeder extends Seeder
{
    /** @var list<array{name:string,tariff:int,days_min:int,days_max:int}> */
    private const REGIONS = [
        ['name' => 'Москва',           'tariff' => 300, 'days_min' => 1, 'days_max' => 2],
        ['name' => 'Санкт-Петербург',  'tariff' => 350, 'days_min' => 1, 'days_max' => 3],
        ['name' => 'Казань',           'tariff' => 450, 'days_min' => 3, 'days_max' => 6],
        ['name' => 'Новосибирск',      'tariff' => 550, 'days_min' => 5, 'days_max' => 10],
        ['name' => 'Екатеринбург',     'tariff' => 500, 'days_min' => 4, 'days_max' => 8],
        ['name' => 'Нижний Новгород',  'tariff' => 400, 'days_min' => 2, 'days_max' => 5],
        ['name' => 'Краснодар',        'tariff' => 450, 'days_min' => 3, 'days_max' => 6],
        ['name' => 'Самара',           'tariff' => 500, 'days_min' => 3, 'days_max' => 6],
        ['name' => 'Воронеж',          'tariff' => 450, 'days_min' => 2, 'days_max' => 5],
        ['name' => 'Ростов-на-Дону',   'tariff' => 450, 'days_min' => 3, 'days_max' => 6],
        ['name' => 'Уфа',              'tariff' => 500, 'days_min' => 4, 'days_max' => 7],
        ['name' => 'Челябинск',        'tariff' => 500, 'days_min' => 4, 'days_max' => 8],
    ];

    public function run(): void
    {
        foreach (self::REGIONS as $region) {
            DeliveryRegion::query()->updateOrCreate(
                ['name' => $region['name']],
                [
                    'tariff'            => number_format($region['tariff'], 2, '.', ''),
                    'delivery_days_min' => $region['days_min'],
                    'delivery_days_max' => $region['days_max'],
                    'is_active'         => true,
                ],
            );
        }
    }
}
