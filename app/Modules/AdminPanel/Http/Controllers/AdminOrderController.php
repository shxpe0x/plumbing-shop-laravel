<?php

declare(strict_types=1);

namespace App\Modules\AdminPanel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notification\Services\NotificationDispatcher;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Models\OrderStatusHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * AdminOrderController — управление заказами (Req 14.1–14.8).
 */
final class AdminOrderController extends Controller
{
    /** Допустимые админ-статусы (Req 14.2). */
    public const ADMIN_STATUSES = [
        Order::STATUS_NEW,
        Order::STATUS_PROCESSING,
        Order::STATUS_SHIPPED,
        Order::STATUS_DELIVERED,
        Order::STATUS_COMPLETED,
        Order::STATUS_CANCELLED,
    ];

    public function __construct(private readonly NotificationDispatcher $notifier)
    {
    }

    public function index(Request $request): View
    {
        $q = Order::query()->with(['user']);

        if ($status = $request->query('status')) {
            $q->whereIn('status', is_array($status) ? $status : [$status]);
        }
        if ($from = $request->query('from')) {
            $q->whereDate('placed_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $q->whereDate('placed_at', '<=', $to);
        }
        if ($customer = $request->query('customer')) {
            $q->where(function ($qb) use ($customer): void {
                $qb->where('full_name', 'like', "%{$customer}%")
                   ->orWhere('email', 'like', "%{$customer}%")
                   ->orWhere('id', $customer);
            });
        }

        $orders = $q->orderByDesc('placed_at')->paginate(50)->appends($request->query());

        return view('admin.orders.index', ['orders' => $orders]);
    }

    public function show(int $id): View
    {
        $order = Order::query()->with(['items', 'history.actor'])->findOrFail($id);

        return view('admin.orders.show', ['order' => $order]);
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', self::ADMIN_STATUSES)],
        ]);

        $order = Order::query()->findOrFail($id);

        if ($order->status === $data['status']) {
            return back()->with('error', 'Статус совпадает с текущим — изменение отклонено.');
        }

        DB::transaction(function () use ($order, $data, $request): void {
            $previous = $order->status;
            $order->status = $data['status'];
            $order->save();

            OrderStatusHistory::create([
                'order_id'    => $order->id,
                'actor_id'    => $request->user()->id,
                'from_status' => $previous,
                'to_status'   => $data['status'],
                'at'          => now(),
            ]);
        });

        // Уведомление клиенту (Req 14.5, 14.7).
        $this->notifier->email(
            $order->email,
            'order_status_changed',
            ['order_number' => $order->number, 'status' => $data['status']],
            target: 'order',
            targetId: $order->id,
        );

        if (! empty($order->phone)) {
            $this->notifier->sms(
                $order->phone,
                'order_status_changed_sms',
                ['order_number' => $order->number, 'status' => $data['status']],
                target: 'order',
                targetId: $order->id,
            );
        }

        return back()->with('status', 'Статус обновлён.');
    }
}
