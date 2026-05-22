@extends('admin.layout')

@section('title', 'Аналитика')

@section('content')
<h1 class="text-h3 font-bold">Аналитика</h1>

<form method="GET" class="mt-4 flex gap-3 flex-wrap items-end">
    <div>
        <label class="block text-body-sm">От</label>
        <input type="date" name="from" value="{{ $from }}" class="input-pill">
    </div>
    <div>
        <label class="block text-body-sm">До</label>
        <input type="date" name="to" value="{{ $to }}" class="input-pill">
    </div>
    <button class="btn-outline">Применить</button>
</form>

@if ($error)
    <div class="mt-4 rounded-2xl bg-red-50 text-red-900 px-4 py-3 text-body-sm">{{ $error }}</div>
@else
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
        <div class="bg-canvas rounded-2xl p-6">
            <p class="text-body-sm text-ink-muted">Уникальных посетителей</p>
            <p class="text-h4 font-bold">{{ $traffic['unique_visitors'] ?? 0 }}</p>
        </div>
        <div class="bg-canvas rounded-2xl p-6">
            <p class="text-body-sm text-ink-muted">Просмотров страниц</p>
            <p class="text-h4 font-bold">{{ $traffic['page_views'] ?? 0 }}</p>
        </div>
        <div class="bg-canvas rounded-2xl p-6">
            <p class="text-body-sm text-ink-muted">Регистраций</p>
            <p class="text-h4 font-bold">{{ $activity['registrations'] ?? 0 }}</p>
        </div>
        <div class="bg-canvas rounded-2xl p-6">
            <p class="text-body-sm text-ink-muted">Оформлено заказов</p>
            <p class="text-h4 font-bold">{{ $conversion['orders_placed'] ?? 0 }}</p>
        </div>
    </div>

    @if (! empty($sales['rows']))
        <h2 class="mt-8 text-h4 font-bold">Продажи по дням</h2>
        <table class="w-full mt-4 text-body-sm bg-canvas rounded-2xl overflow-hidden">
            <thead class="bg-canvas-soft text-left">
                <tr>
                    <th class="p-3">Период</th>
                    <th class="p-3">Заказы</th>
                    <th class="p-3">Выручка</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sales['rows'] as $r)
                    <tr class="border-t">
                        <td class="p-3">{{ $r['label'] }}</td>
                        <td class="p-3">{{ $r['orders_count'] }}</td>
                        <td class="p-3">{{ $r['revenue'] }} ₽</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="mt-6 text-body-sm text-ink-muted">Нет данных за выбранный период.</p>
    @endif
@endif
@endsection
