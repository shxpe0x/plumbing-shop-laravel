<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * OrderSeeder — 3 демонстрационных заказа для customer@plumbing.local
 * с разными статусами: completed (10 дней назад), processing (3 дня назад),
 * new (вчера). Идемпотентен: чистит существующие заказы customer-а перед
 * повторным заполнением, чтобы не дублировать.
 */
final class OrderSeeder extends Seeder
{
    public function run(): void
    {
        /** @var User|null $customer */
        $customer = User::query()->where('email', 'customer@plumbing.local')->first();
        if ($customer === null) {
            return;
        }

        // Стираем существующие демо-заказы покупателя для идемпотентности.
        // Order_items и order_status_history удаляются каскадно (см. миграции).
        Order::query()->where('user_id', $customer->id)->delete();

        $products = Product::query()
            ->where('is_published', true)
            ->where('stock', '>', 0)
            ->orderBy('id')
            ->limit(20)
            ->get();
        if ($products->count() < 4) {
            return;
        }

        $address = $customer->address ?: 'г. Москва, ул. Тверская, д. 10, кв. 5';
        $now = Carbon::now();

        $orders = [
            [
                'status'    => Order::STATUS_COMPLETED,
                'placed_at' => $now->copy()->subDays(10),
                'item_indices' => [0, 1, 2],
                'payment'   => Order::PAYMENT_ONLINE,
            ],
            [
                'status'    => Order::STATUS_PROCESSING,
                'placed_at' => $now->copy()->subDays(3),
                'item_indices' => [3, 4],
                'payment'   => Order::PAYMENT_ON_DELIVERY,
            ],
            [
                'status'    => Order::STATUS_NEW,
                'placed_at' => $now->copy()->subDay(),
                'item_indices' => [5, 6, 7, 8],
                'payment'   => Order::PAYMENT_ONLINE,
            ],
        ];

        foreach ($orders as $i => $cfg) {
            $itemsForOrder = collect($cfg['item_indices'])
                ->map(fn (int $idx) => $products[$idx] ?? null)
                ->filter()
                ->values();
            if ($itemsForOrder->isEmpty()) {
                continue;
            }

            $subtotal = 0.0;
            $itemRows = [];
            foreach ($itemsForOrder as $j => $product) {
                $qty = 1 + ($j % 2);
                $unit = (float) $product->price;
                $line = round($unit * $qty, 2);
                $subtotal += $line;
                $itemRows[] = [
                    'product_id'    => $product->id,
                    'name_snapshot' => mb_substr($product->name, 0, 200),
                    'sku_snapshot'  => $product->sku,
                    'unit_price'    => number_format($unit, 2, '.', ''),
                    'qty'           => $qty,
                    'line_total'    => number_format($line, 2, '.', ''),
                ];
            }

            // Уникальный номер заказа: повторяем генерацию до успеха
            // (UNIQUE-индекс — миграция 2025_01_15_000009).
            $number = Order::generateNumber($cfg['placed_at']);
            for ($attempt = 0; $attempt < 5; $attempt++) {
                if (! Order::query()->where('number', $number)->exists()) {
                    break;
                }
                $number = Order::generateNumber($cfg['placed_at']);
            }

            /** @var Order $order */
            $order = Order::query()->create([
                'number'         => $number,
                'user_id'        => $customer->id,
                'full_name'      => $customer->full_name,
                'email'          => $customer->email,
                'phone'          => $customer->phone ?: '+79990000003',
                'address'        => $address,
                'payment_method' => $cfg['payment'],
                'comment'        => null,
                'subtotal'       => number_format($subtotal, 2, '.', ''),
                'total'          => number_format($subtotal, 2, '.', ''),
                'status'         => $cfg['status'],
                'placed_at'      => $cfg['placed_at'],
                'created_at'     => $cfg['placed_at'],
                'updated_at'     => $cfg['placed_at'],
            ]);

            foreach ($itemRows as $row) {
                OrderItem::query()->create(array_merge($row, [
                    'order_id'   => $order->id,
                    'created_at' => $cfg['placed_at'],
                    'updated_at' => $cfg['placed_at'],
                ]));
            }
        }
    }
}
