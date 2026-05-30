<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Order\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * AccountController — личный кабинет (Req 8.1–8.8).
 *
 *  - dashboard      — обзор раздела;
 *  - orders         — «Мои заказы», постранично 20 (Req 8.1);
 *  - cancel         — отмена заказа из {new, processing} (Req 8.3, 8.4);
 *  - favorites      — список избранного с лимитом 200 (Req 8.5);
 *  - profile        — форма профиля и подписки (Req 8.6, 8.7, 8.8).
 */
final class AccountController extends Controller
{
    public function dashboard(Request $request): View
    {
        return view('account.dashboard', [
            'user' => $request->user(),
        ]);
    }

    public function orders(Request $request): View
    {
        $orders = Order::query()
            ->forUser($request->user()->id)
            ->orderByDesc('placed_at')
            ->paginate(20);

        return view('account.orders', [
            'orders' => $orders,
        ]);
    }

    public function cancelOrder(Request $request, int $orderId): RedirectResponse
    {
        $order = Order::query()
            ->forUser($request->user()->id)
            ->whereKey($orderId)
            ->first();

        if ($order === null) {
            abort(404);
        }

        if (! in_array($order->status, Order::CANCELLABLE_BY_CUSTOMER, true)) {
            return back()->with('error', 'Заказ уже передан в доставку');
        }

        DB::transaction(function () use ($order, $request): void {
            $previous = $order->status;
            $order->status = Order::STATUS_CANCELLED;
            $order->save();

            \App\Modules\Order\Models\OrderStatusHistory::create([
                'order_id'    => $order->id,
                'actor_id'    => $request->user()->id,
                'from_status' => $previous,
                'to_status'   => Order::STATUS_CANCELLED,
                'at'          => now(),
            ]);
        });

        return back()->with('status', "Заказ №{$order->number} отменён.");
    }

    public function favorites(Request $request): View
    {
        $favorites = DB::table('favorites')
            ->where('user_id', $request->user()->id)
            ->join('products', 'products.id', '=', 'favorites.product_id')
            ->orderByDesc('favorites.created_at')
            ->paginate(20, ['products.*', 'favorites.created_at as fav_at']);

        return view('account.favorites', [
            'favorites' => $favorites,
        ]);
    }

    public function addFavorite(Request $request): RedirectResponse
    {
        $productId = (int) $request->input('product_id');
        $userId    = (int) $request->user()->id;

        $count = DB::table('favorites')->where('user_id', $userId)->count();
        if ($count >= 200) {
            return back()->with('error', 'Достигнут лимит 200 товаров в избранном.');
        }

        DB::table('favorites')->updateOrInsert(
            ['user_id' => $userId, 'product_id' => $productId],
            ['created_at' => now()]
        );

        return back()->with('status', 'Товар добавлен в избранное.');
    }

    public function removeFavorite(Request $request, int $productId): RedirectResponse
    {
        DB::table('favorites')
            ->where('user_id', $request->user()->id)
            ->where('product_id', $productId)
            ->delete();

        return back()->with('status', 'Товар удалён из избранного.');
    }

    public function profile(Request $request): View
    {
        return view('account.profile', [
            'user' => $request->user(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        // Нормализация телефона: маска «+7 (905) 123-45-67» приходит с разделителями.
        $rawPhone = (string) $request->input('phone', '');
        $digits = preg_replace('/\D/', '', $rawPhone) ?? '';
        if ($digits !== '' && str_starts_with($digits, '8') && strlen($digits) === 11) {
            $digits = '7' . substr($digits, 1);
        }
        if ($digits !== '' && strlen($digits) === 11 && $digits[0] === '7') {
            $request->merge(['phone' => '+' . $digits]);
        }

        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\s\-]+$/u'],
            'phone'     => ['required', 'string', 'regex:/^\+7\d{10}$/'],
            'email'     => [
                'required',
                'email:rfc',
                'max:254',
                Rule::unique('users', 'email')->ignore($request->user()->id),
            ],
            'address'   => ['required', 'string', 'min:10', 'max:500'],
            'subscribed_to_news' => ['nullable', 'boolean'],
            'birthday'           => ['nullable', 'date', 'before:today'],
            'gender'             => ['nullable', 'in:male,female,other'],
            'city'               => ['nullable', 'string', 'max:100'],
        ], [
            'full_name.required' => 'Укажите ФИО.',
            'full_name.regex'    => 'ФИО должно содержать только буквы, пробелы и дефисы.',
            'phone.regex'        => 'Телефон в формате +7XXXXXXXXXX.',
            'email.email'        => 'Введите корректный email.',
            'email.unique'       => 'Этот email уже используется другой учётной записью.',
            'address.min'        => 'Адрес должен содержать не менее :min символов.',
            'birthday.before'    => 'Дата рождения должна быть в прошлом.',
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->fill([
            'full_name' => $data['full_name'],
            'phone'     => $data['phone'],
            'email'     => $data['email'],
            'address'   => $data['address'],
            'subscribed_to_news' => (bool) ($data['subscribed_to_news'] ?? false),
            'birthday'           => $data['birthday'] ?? null,
            'gender'             => $data['gender'] ?? null,
            'city'               => $data['city'] ?? null,
        ])->save();

        return back()->with('status', 'Профиль обновлён.');
    }
}
