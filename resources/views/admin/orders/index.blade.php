@extends('admin.layout')

@section('title', 'Заказы')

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
@endphp

<h1 class="text-h3 font-bold">Заказы</h1>

<form method="GET" class="mt-4 flex flex-wrap gap-3 items-end">
    <div>
        <label class="block text-body-sm">Статус</label>
        <select name="status" class="input-pill">
            <option value="">Все статусы</option>
            @foreach ($statusLabels as $k => $label)
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-body-sm">От</label>
        <input type="date" name="from" value="{{ request('from') }}" class="input-pill">
    </div>
    <div>
        <label class="block text-body-sm">До</label>
        <input type="date" name="to" value="{{ request('to') }}" class="input-pill">
    </div>
    <div class="flex-1">
        <label class="block text-body-sm">Клиент</label>
        <input name="customer" value="{{ request('customer') }}" class="input-pill" placeholder="Имя / email / ID">
    </div>
    <button class="btn-outline">Применить</button>
</form>

<table class="w-full mt-6 text-body-sm bg-canvas rounded-2xl overflow-hidden">
    <thead class="text-left bg-canvas-soft">
        <tr>
            <th class="p-3">№ заказа</th>
            <th class="p-3">Дата</th>
            <th class="p-3">Клиент</th>
            <th class="p-3">Сумма</th>
            <th class="p-3">Статус</th>
            <th class="p-3 text-right">Действия</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($orders as $o)
            <tr class="border-t">
                <td class="p-3">{{ $o->number }}</td>
                <td class="p-3">{{ optional($o->placed_at)->format('d.m.Y H:i') }}</td>
                <td class="p-3">{{ $o->full_name }}<br><span class="text-ink-muted">{{ $o->email }}</span></td>
                <td class="p-3">{{ number_format((float)$o->total, 2, ',', ' ') }} ₽</td>
                <td class="p-3">{{ $statusLabels[$o->status] ?? $o->status }}</td>
                <td class="p-3 text-right">
                    <a href="{{ route('admin.orders.show', $o->id) }}" class="text-accent hover:underline">Открыть</a>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="mt-6">{{ $orders->links() }}</div>
@endsection
