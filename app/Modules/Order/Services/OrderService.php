<?php

declare(strict_types=1);

namespace App\Modules\Order\Services;

use App\Modules\Cart\Models\CartItem;
use App\Modules\Cart\Services\CartService;
use App\Modules\Catalog\Models\Product;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderItem;
use App\Modules\Order\Models\OrderStatusHistory;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * OrderService — оформление заказов и переходы статусов (Order_Module).
 *
 * Этот класс реализует часть задачи 7.2 (метод {@see self::place()}) —
 * атомарное создание Order из текущего состояния корзины с очисткой корзины
 * и фиксацией начального статуса в `order_status_history`.
 *
 * Покрытие требований:
 *  - 6.3 — пустая корзина блокирует оформление: бросается
 *    {@see DomainException} «Cart is empty», транзакция откатывается, в БД
 *    не появляется ни одной записи Order/OrderItem, корзина не изменяется.
 *  - 6.5 — атомарное создание Order и его позиций, генерация уникального
 *    номера, фиксация status=`new`, очистка корзины, возврат модели заказа
 *    для последующего рендеринга страницы подтверждения.
 *  - 6.6 — при любом исключении внутри {@see DB::transaction()} происходит
 *    откат: корзина не очищается, заказ не сохраняется. Caller (контроллер)
 *    ловит исключение и показывает Customer сообщение об ошибке создания
 *    заказа с возможностью повторной отправки.
 *  - 14.3 — при создании заказа в `order_status_history` вставляется запись
 *    `(from=null, to='new', actor=userId, at=now())`.
 */
class OrderService
{
    /**
     * Максимальное число попыток сгенерировать уникальный номер заказа при
     * коллизии UNIQUE-индекса `orders.number` (Requirement 6.5). Шанс
     * совпадения 6-значной случайной части в пределах одного дня крайне
     * низок, но защита от коллизии должна быть детерминированной.
     */
    public const MAX_NUMBER_RETRIES = 3;

    /**
     * MySQL-код ошибки нарушения уникального индекса. Используется как
     * fallback на тот случай, если SQLSTATE драйвера отличается от 23000.
     */
    private const MYSQL_DUPLICATE_ENTRY_ERROR_CODE = 1062;

    /**
     * Создаёт Order из текущего состояния корзины и возвращает его.
     *
     * Алгоритм:
     *  1. В транзакции получаем актуальную корзину и её позиции (с join по
     *     товарам — нужны `name`, `sku` для snapshot-полей `OrderItem`).
     *  2. Если позиций нет — бросаем DomainException(«Cart is empty»).
     *     Транзакция откатывается, состояние БД не меняется.
     *  3. Генерируем номер заказа `YYYYMMDD-XXXXXX` через
     *     {@see Order::generateNumber()}; при коллизии UNIQUE-индекса
     *     повторяем до {@see self::MAX_NUMBER_RETRIES} раз.
     *  4. Вставляем `OrderItem` для каждой позиции корзины, считая
     *     `subtotal = Σ qty * unit_price_snapshot`.
     *  5. Записываем `total = subtotal` (доставка/скидки добавляются в
     *     более поздних задачах) и сохраняем заказ.
     *  6. Пишем запись в `order_status_history` `(null → new)`.
     *  7. Очищаем корзину через {@see CartService::clear()}.
     *
     * При любом исключении ({@see QueryException}, бизнес-ошибки, race
     * condition) Laravel откатывает транзакцию автоматически: корзина
     * остаётся как была, ни Order, ни OrderItem, ни история не сохраняются.
     *
     * @param  array<string, mixed>  $data  Валидированные данные из
     *         {@see \App\Modules\Order\Http\Requests\CheckoutFormRequest}.
     *         Ожидаются ключи: full_name, phone, email, address,
     *         payment_method, comment (опц.).
     * @param  int|null  $userId  ID авторизованного покупателя или null
     *         для гостя (заказ может быть оформлен без регистрации).
     *
     * @throws DomainException     если корзина пуста (Requirement 6.3).
     * @throws QueryException      если не удаётся подобрать уникальный
     *                              номер заказа за {@see self::MAX_NUMBER_RETRIES}
     *                              попыток. Транзакция откатывается.
     * @throws Throwable            при любом другом сбое во время вставки
     *                              позиций или записи истории — Laravel
     *                              откатывает транзакцию и пробрасывает
     *                              исключение наверх (Requirement 6.6).
     */
    public function place(CartService $cart, array $data, ?int $userId): Order
    {
        return DB::transaction(function () use ($cart, $data, $userId): Order {
            $cartModel = $cart->get()->fresh(['items']);

            $items = $cartModel?->items ?? collect();

            if ($items->isEmpty()) {
                // Requirement 6.3 — заказ невозможно оформить без товаров.
                throw new DomainException('Cart is empty');
            }

            // Загружаем товары с pessimistic lock, чтобы между проверкой stock
            // и списанием никто другой не оформил тот же товар (Req 4.4 / 5.6 +
            // консистентность ассортимента под нагрузкой).
            $productIds = $items->pluck('product_id')->all();

            /** @var \Illuminate\Support\Collection<int, Product> $products */
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Pre-flight: убеждаемся, что все товары существуют, опубликованы
            // и stock покрывает запрошенное qty. Если нет — отказ, корзина и
            // склад не меняются.
            foreach ($items as $item) {
                /** @var \App\Modules\Cart\Models\CartItem $item */
                $product = $products->get($item->product_id);
                if ($product === null || ! $product->is_published) {
                    throw new DomainException(sprintf(
                        'Товар (id=%d) недоступен для покупки.',
                        $item->product_id,
                    ));
                }

                if ((int) $product->stock < (int) $item->qty) {
                    throw new DomainException(sprintf(
                        'Товара «%s» недостаточно на складе. Доступно: %d.',
                        (string) $product->name,
                        (int) $product->stock,
                    ));
                }
            }

            // Создаём Order. Номер генерируется retry-циклом, чтобы
            // конфликт UNIQUE(number) не валил всю транзакцию.
            $order = $this->createOrderWithUniqueNumber($data, $userId);

            $subtotal = '0.00';

            foreach ($items as $item) {
                /** @var \App\Modules\Cart\Models\CartItem $item */
                $product = $products->get($item->product_id);

                // Snapshot полей name/sku берётся из текущего состояния
                // товара в каталоге — это допустимо, так как заказ
                // оформляется именно в этот момент.
                $nameSnapshot = $product?->name ?? '';
                $skuSnapshot  = $product?->sku  ?? '';

                $unitPrice = (string) $item->unit_price_snapshot;
                $lineTotal = bcmul((string) $item->qty, $unitPrice, 2);
                $subtotal  = bcadd($subtotal, $lineTotal, 2);

                $this->persistOrderItem($order, [
                    'order_id'      => $order->id,
                    'product_id'    => $item->product_id,
                    'name_snapshot' => $nameSnapshot,
                    'sku_snapshot'  => $skuSnapshot,
                    'unit_price'    => $unitPrice,
                    'qty'           => $item->qty,
                    'line_total'    => $lineTotal,
                ]);

                // Списываем stock атомарно с созданием order_item.
                if ($product !== null) {
                    $product->stock = (int) $product->stock - (int) $item->qty;
                    $product->save();
                }
            }

            // Сейчас стоимость доставки/скидок в общую сумму не входит
            // (соответствующая логика — задача 16). Поэтому total = subtotal.
            $order->subtotal = $subtotal;
            $order->total    = $subtotal;
            $order->save();

            // Стартовая запись истории статусов (Requirement 14.3):
            // from=null означает «заказ только что создан».
            OrderStatusHistory::create([
                'order_id'    => $order->id,
                'actor_id'    => $userId,
                'from_status' => null,
                'to_status'   => Order::STATUS_NEW,
                'at'          => now(),
            ]);

            // Очищаем корзину только после того, как всё остальное
            // успешно сохранено. Если эта операция бросит — транзакция
            // откатится и корзина не пострадает.
            $cart->clear();

            return $order;
        });
    }

    /**
     * Создаёт Order, повторяя генерацию номера при коллизии UNIQUE-индекса
     * `orders.number`. Это страховка от теоретически возможного дубля
     * 6-значной случайной части в формате `YYYYMMDD-XXXXXX`.
     *
     * Метод выбрасывает последний `QueryException`, если все
     * {@see self::MAX_NUMBER_RETRIES} попыток дали duplicate-entry.
     * Любая другая SQL-ошибка пробрасывается сразу, без повторов.
     *
     * @param  array<string, mixed>  $data
     */
    private function createOrderWithUniqueNumber(array $data, ?int $userId): Order
    {
        $lastException = null;

        for ($attempt = 1; $attempt <= self::MAX_NUMBER_RETRIES; $attempt++) {
            try {
                return Order::create([
                    'number'         => $this->generateOrderNumber(),
                    'user_id'        => $userId,
                    'full_name'      => (string) ($data['full_name'] ?? ''),
                    'email'          => (string) ($data['email'] ?? ''),
                    'phone'          => (string) ($data['phone'] ?? ''),
                    'address'        => (string) ($data['address'] ?? ''),
                    'payment_method' => (string) ($data['payment_method'] ?? Order::PAYMENT_ON_DELIVERY),
                    'comment'        => isset($data['comment']) && $data['comment'] !== ''
                        ? (string) $data['comment']
                        : null,
                    'subtotal'       => '0.00',
                    'total'          => '0.00',
                    'status'         => Order::STATUS_NEW,
                    'placed_at'      => now(),
                ]);
            } catch (QueryException $e) {
                if (! $this->isDuplicateNumberError($e)) {
                    // Не наша коллизия — пробрасываем сразу, без повторов.
                    throw $e;
                }

                $lastException = $e;
                // continue: следующая итерация попытается сгенерировать
                // другой случайный номер.
            }
        }

        // Все попытки исчерпаны — отдадим исходное исключение наверх,
        // чтобы транзакция корректно откатилась и сценарий 6.6 сработал.
        throw $lastException;
    }

    /**
     * Генерирует следующий кандидат номера заказа. Вынесено в protected-метод,
     * чтобы тесты могли подменить его через subclass и воспроизвести коллизию
     * UNIQUE-индекса (Requirement 6.5 — повторная попытка при дубликате).
     *
     * Базовая реализация делегирует в {@see Order::generateNumber()}.
     */
    protected function generateOrderNumber(): string
    {
        return Order::generateNumber();
    }

    /**
     * Создаёт запись OrderItem. Вынесено в protected-метод, чтобы тесты могли
     * перехватить вставку и воспроизвести сценарий 6.6 (сбой во время записи
     * позиций) без подмены глобальных служб.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function persistOrderItem(Order $order, array $attributes): OrderItem
    {
        return OrderItem::create($attributes);
    }

    /**
     * Определяет, является ли исключение нарушением UNIQUE-индекса
     * `orders.number`. Распознаём по SQLSTATE 23000 (стандарт SQL —
     * integrity constraint violation) и/или по MySQL-коду 1062.
     */
    private function isDuplicateNumberError(QueryException $e): bool
    {
        if ($e->getCode() === '23000') {
            return true;
        }

        $errorInfo = $e->errorInfo ?? [];
        $driverCode = $errorInfo[1] ?? null;

        return $driverCode === self::MYSQL_DUPLICATE_ENTRY_ERROR_CODE;
    }
}
