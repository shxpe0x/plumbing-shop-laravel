<?php

declare(strict_types=1);

namespace App\Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AdminPanel\Models\Setting;
use App\Modules\Cart\Services\CartService;
use App\Modules\Notification\Services\NotificationDispatcher;
use App\Modules\Order\Http\Requests\CheckoutFormRequest;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\OrderService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CheckoutController — оформление заказа (Req 6.1–6.8).
 */
final class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly OrderService $orders,
        private readonly NotificationDispatcher $notifier,
    ) {
    }

    public function show(): View
    {
        $cart = $this->cart->get()->load('items.product');
        $settings = Setting::current();

        return view('checkout.show', [
            'cart'     => $cart,
            'items'    => $cart->items,
            'total'    => $cart->subtotal(),
            'settings' => $settings,
        ]);
    }

    public function place(CheckoutFormRequest $request): RedirectResponse
    {
        try {
            $order = $this->orders->place(
                $this->cart,
                $request->validated(),
                $request->user()?->id,
            );
        } catch (DomainException $e) {
            // Cart-empty (Req 6.3) и stock/visibility (Req 4.4 / 5.6 / 13.12)
            // — оба бизнес-сценария проходят через DomainException. Сообщение
            // самого исключения уже подходит для UI, поэтому показываем его
            // как есть (на стороне сервиса оно специально написано на русском).
            $message = $e->getMessage() === 'Cart is empty'
                ? 'Корзина пуста. Добавьте товары перед оформлением.'
                : $e->getMessage();

            return back()
                ->withInput($request->except(['_token']))
                ->withErrors(['cart' => $message]);
        } catch (\Throwable $e) {
            report($e);
            return back()
                ->withInput($request->except(['_token']))
                ->withErrors(['general' => 'Не удалось оформить заказ. Попробуйте ещё раз.']);
        }

        // Уведомления (Req 6.7, 6.8) — email + опционально SMS.
        $this->notifier->email(
            $order->email,
            'order_created',
            ['order_number' => $order->number, 'name' => $order->full_name],
            target: 'order',
            targetId: $order->id,
        );

        if ($order->phone !== '') {
            $this->notifier->sms(
                $order->phone,
                'order_created_sms',
                ['order_number' => $order->number],
                target: 'order',
                targetId: $order->id,
            );
        }

        // Сохраняем номер заказа в сессии, чтобы гость без user_id мог увидеть
        // подтверждение (one-shot capability, см. confirm()).
        session()->put(self::CONFIRM_SESSION_KEY, $order->number);

        return redirect()->route('checkout.confirm', ['number' => $order->number])
            ->with('status', 'Заказ оформлен.');
    }

    public function confirm(Request $request, string $number): View
    {
        $order = Order::query()->where('number', $number)->firstOrFail();

        // Защита от IDOR на confirm-странице. Доступ имеет:
        //  - владелец заказа (если был залогинен при оформлении);
        //  - администратор/контент-менеджер;
        //  - гость, у которого номер заказа лежит в сессии после place().
        $user = $request->user();
        $isOwner = $user !== null && $order->user_id !== null && $user->id === $order->user_id;
        $isStaff = $user !== null && ($user->isAdministrator() || $user->isContentManager());
        $isFromSession = session()->get(self::CONFIRM_SESSION_KEY) === $order->number;

        if (! $isOwner && ! $isStaff && ! $isFromSession) {
            abort(404);
        }

        return view('checkout.confirm', [
            'order' => $order,
        ]);
    }

    /** Ключ сессии для one-shot доступа гостя к confirm-странице. */
    private const CONFIRM_SESSION_KEY = 'checkout.last_order_number';
}
