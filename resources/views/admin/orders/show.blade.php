@extends('admin.layout')

@section('title', 'Заказ '.$order->number)

@section('content')
@php
    $statusLabels = [
        'new'        => 'Новый',
        'processing' => 'В обработке',
        'shipped'    => 'Отправлен',
        'delivered'  => 'Доставлен',
        'completed'  => 'Выполнен',
        'cancelled'  => 'Отменён',
    ];
    $paymentLabels = [
        'online' => 'Онлайн-оплата',
        'on_delivery' => 'При получении',
    ];
@endphp

<h1 class="text-h3 font-bold">Заказ {{ $order->number }}</h1>

<div class="grid lg:grid-cols-2 gap-6 mt-6">
    <div class="bg-canvas rounded-2xl p-6">
        <p class="font-bold">Клиент</p>
        <p class="text-body-sm mt-2">{{ $order->full_name }}</p>
        <p class="text-body-sm">{{ $order->email }}</p>
        <p class="text-body-sm">{{ $order->phone }}</p>
        <p class="text-body-sm mt-3"><strong>Адрес доставки:</strong> {{ $order->address }}</p>
        <p class="text-body-sm">Способ оплаты: {{ $paymentLabels[$order->payment_method] ?? $order->payment_method }}</p>
        @if ($order->comment)<p class="text-body-sm mt-2">Комментарий: {{ $order->comment }}</p>@endif
    </div>

    <div class="bg-canvas rounded-2xl p-6">
        <p class="font-bold">Изменить статус</p>
        <form action="{{ route('admin.orders.status', $order->id) }}" method="POST" class="mt-3 flex gap-2 flex-wrap">
            @csrf
            <select name="status" class="input-pill">
                @foreach ($statusLabels as $k => $label)
                    <option value="{{ $k }}" @selected($order->status === $k)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn-primary">Сохранить</button>
        </form>

        <p class="font-bold mt-6">История изменений</p>
        <ul class="mt-2 text-body-sm space-y-1">
            @foreach ($order->history as $h)
                <li>
                    {{ optional($h->at)->format('d.m.Y H:i') }} —
                    {{ $h->from_status ? ($statusLabels[$h->from_status] ?? $h->from_status) : '∅' }}
                    →
                    {{ $statusLabels[$h->to_status] ?? $h->to_status }}
                </li>
            @endforeach
        </ul>
    </div>
</div>

<table class="w-full mt-6 text-body-sm bg-canvas rounded-2xl overflow-hidden">
    <thead class="text-left bg-canvas-soft">
        <tr>
            <th class="p-3">Товар</th>
            <th class="p-3">Артикул</th>
            <th class="p-3">Количество</th>
            <th class="p-3">Цена</th>
            <th class="p-3">Сумма</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($order->items as $i)
            <tr class="border-t">
                <td class="p-3">{{ $i->name_snapshot }}</td>
                <td class="p-3">{{ $i->sku_snapshot }}</td>
                <td class="p-3">{{ $i->qty }}</td>
                <td class="p-3">{{ number_format((float)$i->unit_price, 2, ',', ' ') }} ₽</td>
                <td class="p-3">{{ number_format((float)$i->line_total, 2, ',', ' ') }} ₽</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr class="border-t bg-canvas-soft">
            <td colspan="4" class="p-3 text-right font-bold">Итого:</td>
            <td class="p-3 font-bold">{{ number_format((float)$order->total, 2, ',', ' ') }} ₽</td>
        </tr>
    </tfoot>
</table>
@endsection
