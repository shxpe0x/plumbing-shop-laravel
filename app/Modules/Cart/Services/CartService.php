<?php

declare(strict_types=1);

namespace App\Modules\Cart\Services;

use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use DomainException;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * CartService — управление корзиной для гостя и Registered_User.
 *
 * Хранение (Requirements 5.7, 5.8):
 *  - Registered_User → таблицы `carts`/`cart_items` (≥30 дней).
 *  - Guest           → серверная запись `carts` с session_id + кука
 *    `cart_session_id`, действующая в течение текущей сессии браузера.
 *    Содержимое корзины при этом доступно через серверный sticky-state;
 *    клиентский `localStorage` (по дизайну) — это второй слой кэша на UI,
 *    но «истиной» для серверных вычислений выступает таблица `cart_items`.
 *
 * Снимок цены (Requirements 5.7, 5.1, 5.2):
 *  - `unit_price_snapshot` фиксируется при первом добавлении товара. Повторное
 *    добавление того же товара суммирует qty, но снимок цены НЕ обновляется,
 *    чтобы общий итог корзины оставался стабильным.
 *
 * Слияние гостевой корзины при логине (одноразово):
 *  - `mergeGuestCart()` переносит позиции из гостевой корзины в персональную,
 *    суммируя qty в случае пересечения и удаляя гостевую запись после переноса.
 *
 * Контракт ошибок:
 *  - `add()` бросает {@see DomainException}, если товар недоступен
 *    (`is_published=false` или `stock=0`). Caller-у следует поймать исключение
 *    и показать пользователю сообщение об ошибке.
 *  - `updateQty()` сам приводит qty к диапазону [0..min(99, stock)]; при qty=0
 *    позиция удаляется (Requirement 5.4).
 */
class CartService
{
    /**
     * Имя HTTP-cookie, в которой живёт гостевой session-id корзины.
     * Срок жизни — 30 дней (на стороне браузера); серверная запись `carts`
     * чистится фоновой задачей по истечении session lifetime (Requirement 5.8).
     */
    public const GUEST_COOKIE = 'cart_session_id';

    /** TTL гостевой куки в минутах (30 дней). */
    private const GUEST_COOKIE_TTL_MINUTES = 60 * 24 * 30;

    /** Жёсткий потолок qty на позицию (Requirement 5.1). */
    public const MAX_QTY = 99;

    /**
     * Текст последнего «информационного» уведомления, накопленного в рамках
     * текущего жизненного цикла сервиса. Заполняется методами `add()` и
     * `updateQty()` в случаях, когда требуемое qty было ограничено сервером:
     *
     *  - превышен потолок 99 → уведомление о диапазоне 1..99 (Requirement 5.3);
     *  - превышен текущий остаток → уведомление с названием товара и остатком
     *    (Requirement 5.6).
     *
     * Это «мягкая» сигнализация: операция при этом считается успешной, qty
     * приводится к допустимому значению, а контроллер показывает текст
     * пользователю на UI.
     */
    private ?string $lastNotice = null;

    public function __construct(
        private readonly Request $request,
        private readonly AuthFactory $auth,
    ) {
    }

    /**
     * Прочитать накопленный текст уведомления о капе qty (без сброса).
     *
     * @see CartService::$lastNotice
     */
    public function getLastNotice(): ?string
    {
        return $this->lastNotice;
    }

    /**
     * Возвращает активную корзину для текущего запроса.
     *
     * Идентификация владельца:
     *  - если пользователь залогинен → корзина по user_id;
     *  - иначе                       → корзина по session_id из cookie
     *    `cart_session_id`. Если cookie отсутствует — генерируется UUID и
     *    ставится в очередь на отправку клиенту (Cookie::queue).
     *
     * Метод идемпотентен: повторный вызов в рамках одного запроса вернёт
     * ту же запись (firstOrCreate).
     */
    public function get(): Cart
    {
        $userId = $this->auth->guard()->id();

        if ($userId !== null) {
            return Cart::firstOrCreate(
                ['user_id' => (int) $userId, 'session_id' => null],
            );
        }

        return Cart::firstOrCreate(
            ['user_id' => null, 'session_id' => $this->resolveGuestSessionId()],
        );
    }

    /**
     * Добавить товар в корзину. Если позиция уже есть — qty суммируется,
     * `unit_price_snapshot` НЕ обновляется (стабильность итога).
     *
     * Бросает DomainException, если товар недоступен (Requirements 4.4, 4.6, 5.6):
     *  - снят с публикации;
     *  - остаток на складе равен 0.
     *
     * Дополнительно qty ограничивается верхней границей `min(99, stock)`
     * (Requirement 5.6 — уведомление о превышении остатка показывается на UI).
     */
    public function add(int $productId, int $qty): CartItem
    {
        if ($qty < 1) {
            throw new DomainException('Quantity must be at least 1.');
        }

        $this->lastNotice = null;

        return DB::transaction(function () use ($productId, $qty): CartItem {
            /** @var Product|null $product */
            $product = Product::query()->lockForUpdate()->find($productId);

            if ($product === null || ! $product->is_published || $product->stock < 1) {
                throw new DomainException('Product not available');
            }

            $cart = $this->get();

            /** @var CartItem|null $existing */
            $existing = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            $cap = min(self::MAX_QTY, (int) $product->stock);

            if ($existing !== null) {
                $requested = $existing->qty + $qty;
                $newQty = min($cap, $requested);
                if ($newQty < $requested) {
                    $this->setCapNotice((string) $product->name, $newQty, (int) $product->stock);
                }
                $existing->qty = $newQty;
                $existing->save();

                return $existing;
            }

            $newQty = min($cap, $qty);
            if ($newQty < $qty) {
                $this->setCapNotice((string) $product->name, $newQty, (int) $product->stock);
            }

            return CartItem::create([
                'cart_id'             => $cart->id,
                'product_id'          => $product->id,
                'qty'                 => $newQty,
                'unit_price_snapshot' => $product->price,
            ]);
        });
    }

    /**
     * Обновить количество позиции. Контракт:
     *  - qty < 1 → позиция удаляется (Requirement 5.4 + удобство UI).
     *  - qty валидно → обрезается до min(99, stock).
     *
     * Метод не бросает, если позиция не найдена (no-op).
     *
     * Безопасность: позиция ищется ТОЛЬКО среди позиций корзины текущего
     * пользователя/гостя. Чужой `cart_id` отфильтровывается → 404 не нужен,
     * операция превращается в no-op. Это защищает от IDOR-атак на API
     * корзины (см. ревью).
     */
    public function updateQty(int $itemId, int $qty): void
    {
        $this->lastNotice = null;

        DB::transaction(function () use ($itemId, $qty): void {
            $cart = $this->get();

            /** @var CartItem|null $item */
            $item = CartItem::query()
                ->where('cart_id', $cart->id)
                ->whereKey($itemId)
                ->lockForUpdate()
                ->first();

            if ($item === null) {
                return;
            }

            if ($qty < 1) {
                $item->delete();

                return;
            }

            /** @var Product|null $product */
            $product = Product::query()->find($item->product_id);

            // Если товар сняли с публикации после добавления в корзину,
            // увеличить qty нельзя — снимаем позицию из корзины.
            if ($product === null || ! $product->is_published) {
                $item->delete();

                return;
            }

            $stock = (int) $product->stock;
            $cap = min(self::MAX_QTY, $stock);

            $newQty = $cap > 0 ? min($cap, $qty) : 1;
            if ($newQty < $qty) {
                $this->setCapNotice((string) $product->name, $newQty, $stock);
            }
            $item->qty = $newQty;
            $item->save();
        });
    }

    /**
     * Удалить позицию из корзины (Requirement 5.4). No-op, если уже отсутствует
     * или принадлежит другой корзине (защита от IDOR).
     */
    public function remove(int $itemId): void
    {
        $cart = $this->get();

        CartItem::query()
            ->where('cart_id', $cart->id)
            ->whereKey($itemId)
            ->delete();
    }

    /**
     * Очистить корзину текущего пользователя/сессии. Используется после
     * успешного оформления заказа (Order_Module::place).
     */
    public function clear(): void
    {
        $cart = $this->get();
        CartItem::query()->where('cart_id', $cart->id)->delete();
    }

    /**
     * Слияние гостевой корзины в персональную при логине. Идемпотентно:
     *  - если гостевой корзины нет → no-op;
     *  - если позиция пересекается → qty суммируется (с поправкой на потолок),
     *    `unit_price_snapshot` остаётся как у пользовательской позиции (стабильность);
     *  - после переноса гостевая корзина и её позиции удаляются.
     */
    public function mergeGuestCart(string $sessionId, int $userId): void
    {
        DB::transaction(function () use ($sessionId, $userId): void {
            /** @var Cart|null $guestCart */
            $guestCart = Cart::query()->forSession($sessionId)->lockForUpdate()->first();

            if ($guestCart === null) {
                return;
            }

            /** @var Cart $userCart */
            $userCart = Cart::firstOrCreate(['user_id' => $userId, 'session_id' => null]);

            /** @var \Illuminate\Database\Eloquent\Collection<int, CartItem> $guestItems */
            $guestItems = CartItem::query()
                ->where('cart_id', $guestCart->id)
                ->lockForUpdate()
                ->get();

            foreach ($guestItems as $guestItem) {
                /** @var CartItem|null $existing */
                $existing = CartItem::query()
                    ->where('cart_id', $userCart->id)
                    ->where('product_id', $guestItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    $existing->qty = min(self::MAX_QTY, $existing->qty + $guestItem->qty);
                    $existing->save();

                    continue;
                }

                CartItem::create([
                    'cart_id'             => $userCart->id,
                    'product_id'          => $guestItem->product_id,
                    'qty'                 => min(self::MAX_QTY, $guestItem->qty),
                    'unit_price_snapshot' => $guestItem->unit_price_snapshot,
                ]);
            }

            CartItem::query()->where('cart_id', $guestCart->id)->delete();
            $guestCart->delete();
        });
    }

    /**
     * Сформировать текст уведомления при ограничении qty (Requirements 5.3, 5.6).
     * При `stock=0` сообщение не теряет смысл: caller вверху в add() уже отказал
     * бы по DomainException, а в updateQty() позиция в этом случае не сохранилась
     * бы вовсе. Метод просто формирует строку.
     */
    private function setCapNotice(string $productName, int $cappedQty, int $stock): void
    {
        $name = trim($productName);
        $title = $name !== '' ? $name : 'Товар';

        $this->lastNotice = "{$title}: количество ограничено остатком — {$cappedQty} шт. (доступно на складе: {$stock}).";
    }

    /**
     * Прочитать или сгенерировать гостевой session-id и поставить cookie в очередь.
     */
    private function resolveGuestSessionId(): string
    {
        $existing = $this->request->cookie(self::GUEST_COOKIE);

        if (is_string($existing) && $existing !== '') {
            return $existing;
        }

        $sid = (string) Str::uuid();

        // Кладём в request, чтобы повторный вызов get() в рамках того же
        // запроса не сгенерировал второй UUID.
        $this->request->cookies->set(self::GUEST_COOKIE, $sid);

        Cookie::queue(
            self::GUEST_COOKIE,
            $sid,
            self::GUEST_COOKIE_TTL_MINUTES,
            path: '/',
            domain: null,
            secure: false,
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        );

        return $sid;
    }
}
