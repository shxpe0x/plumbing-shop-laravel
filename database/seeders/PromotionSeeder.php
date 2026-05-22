<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Promotion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * PromotionSeeder — 6 активных акций на 14 дней (3 процентные + 3 фикс. суммы).
 *
 * Идемпотентность: каждый запуск перезаписывает строки по (product_id, kind),
 * чтобы при повторном фреш-сидинге не возникало дубликатов.
 */
final class PromotionSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $startsAt = $now->copy()->subDay();
        $endsAt = $now->copy()->addDays(14);

        // Берём 6 случайных опубликованных товаров (детерминированно — orderBy id).
        $products = Product::query()
            ->where('is_published', true)
            ->orderBy('id')
            ->limit(20)
            ->get();

        if ($products->count() < 6) {
            return; // защита от пустой БД (например, без ProductSeeder)
        }

        // Берём с шагом, чтобы покрыть разные категории.
        $picked = [];
        $step = max(1, (int) floor($products->count() / 6));
        for ($i = 0; $i < 6 && ($i * $step) < $products->count(); $i++) {
            $picked[] = $products[$i * $step];
        }

        $percentSet = [10, 20, 30];
        $fixedSet = [500, 1000, 2500];

        foreach ($picked as $i => $product) {
            $isPercent = $i < 3;
            $data = [
                'kind'         => $i % 2 === 0 ? 'temporary' : 'daily',
                'starts_at'    => $startsAt,
                'ends_at'      => $endsAt,
                'is_published' => true,
                'discount_percent' => null,
                'discount_fixed'   => null,
            ];
            if ($isPercent) {
                $data['discount_percent'] = $percentSet[$i] ?? 10;
            } else {
                // Чтобы не нарушить инвариант discount_fixed <= price.
                $fixed = min($fixedSet[$i - 3] ?? 500, max(100, (int) $product->price - 100));
                $data['discount_fixed'] = number_format($fixed, 2, '.', '');
            }

            // Удаляем предыдущие активные акции по этому товару, чтобы не было
            // конфликта с XOR-валидацией (один товар = одна активная акция).
            Promotion::query()
                ->where('product_id', $product->id)
                ->where('is_published', true)
                ->delete();

            Promotion::query()->create(array_merge($data, ['product_id' => $product->id]));
        }
    }
}
