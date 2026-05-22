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
            return back()
                ->withInput($request->except(['_token']))
                ->withErrors(['cart' => 'Корзина пуста. Добавьте товары перед оформлением.']);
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

        return redirect()->route('checkout.confirm', ['number' => $order->number])
            ->with('status', 'Заказ оформлен.');
    }

    public function confirm(string $number): View
    {
        $order = Order::query()->where('number', $number)->firstOrFail();

        return view('checkout.confirm', [
            'order' => $order,
        ]);
    }
}
