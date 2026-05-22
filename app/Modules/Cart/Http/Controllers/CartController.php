<?php

declare(strict_types=1);

namespace App\Modules\Cart\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cart\Services\CartService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CartController — Storefront-эндпоинты корзины.
 *
 * Покрывает задачу 5.2 (Requirements 5.1–5.6):
 *  - GET  /cart                 — рендер страницы корзины (включая пустое
 *    состояние с кнопкой перехода в каталог, Requirement 5.5);
 *  - POST /cart/items           — AJAX-добавление в корзину (Requirement 5.6:
 *    при превышении остатка возвращается уведомление);
 *  - PATCH /cart/items/{itemId} — AJAX-смена количества (Requirements 5.2, 5.3);
 *  - DELETE /cart/items/{itemId}— удаление позиции (Requirement 5.4).
 *
 * Все AJAX-эндпоинты возвращают JSON-структуру `{ ok, total, items_count, notice? }`,
 * чтобы клиентский код мог одной операцией обновить шапку корзины и показать
 * информационное уведомление об ограничении остатком (если `notice` заполнен).
 */
final class CartController extends Controller
{
    public function __construct(private readonly CartService $cart)
    {
    }

    /**
     * Страница корзины.
     *
     * При пустой корзине показывается сообщение «Корзина пуста» и кнопка
     * перехода в каталог (Requirement 5.5).
     */
    public function index(): View
    {
        $cart = $this->cart->get()->load(['items.product']);

        return view('cart.index', [
            'cart'   => $cart,
            'items'  => $cart->items,
            'total'  => $cart->subtotal(),
            'notice' => $this->cart->getLastNotice(),
        ]);
    }

    /**
     * Добавить товар в корзину (AJAX).
     *
     * Тело запроса:
     *  - product_id : int (обязательно)
     *  - qty        : int [1..99] (обязательно)
     */
    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'qty'        => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_QTY],
        ]);

        try {
            $this->cart->add((int) $data['product_id'], (int) $data['qty']);
        } catch (DomainException $e) {
            return response()->json([
                'ok'    => false,
                'error' => 'Товар недоступен для покупки.',
            ], 422);
        }

        return response()->json($this->summary());
    }

    /**
     * Изменить количество позиции (AJAX). Сервис сам ограничивает qty
     * до min(99, stock) и наполняет notice, если cap сработал
     * (Requirements 5.2, 5.3, 5.6).
     */
    public function updateQty(Request $request, int $itemId): JsonResponse
    {
        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:'.CartService::MAX_QTY],
        ]);

        $this->cart->updateQty($itemId, (int) $data['qty']);

        return response()->json($this->summary());
    }

    /**
     * Удалить позицию из корзины (AJAX, Requirement 5.4).
     */
    public function remove(int $itemId): JsonResponse
    {
        $this->cart->remove($itemId);

        return response()->json($this->summary());
    }

    /**
     * Сводка по корзине после операции: используется во всех AJAX-ответах,
     * чтобы клиент мог обновить шапку и показать уведомление.
     *
     * @return array{ok: bool, total: string, items_count: int, notice: ?string}
     */
    private function summary(): array
    {
        $cart = $this->cart->get()->load(['items']);

        $count = 0;
        foreach ($cart->items as $item) {
            $count += (int) $item->qty;
        }

        return [
            'ok'          => true,
            'total'       => $cart->subtotal(),
            'items_count' => $count,
            'notice'      => $this->cart->getLastNotice(),
        ];
    }
}
