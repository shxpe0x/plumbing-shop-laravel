@extends('admin.layout')

@section('title', 'Регионы доставки')

@section('content')
<div class="flex items-center justify-between flex-wrap gap-3">
    <h1 class="text-h3 font-bold">Регионы доставки</h1>
    <a href="{{ route('admin.delivery-regions.create') }}" class="btn-primary">+ Добавить регион</a>
</div>

<p class="mt-2 text-caption text-muted">Поддерживается до 1000 регионов; тариф от 0 до 1 000 000 ₽ с двумя знаками после запятой.</p>

<table class="mt-6 w-full text-body-sm">
    <thead>
        <tr class="text-left border-b">
            <th class="py-2">Название</th>
            <th class="py-2">Тариф, ₽</th>
            <th class="py-2">Срок (дни)</th>
            <th class="py-2">Активен</th>
            <th class="py-2 w-32 text-right">Действия</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($regions as $r)
            <tr class="border-b">
                <td class="py-2 font-medium">{{ $r->name }}</td>
                <td class="py-2">{{ number_format((float) $r->tariff, 2, ',', ' ') }}</td>
                <td class="py-2 text-muted">
                    @if ($r->delivery_days_min || $r->delivery_days_max)
                        {{ $r->delivery_days_min }}–{{ $r->delivery_days_max }}
                    @else — @endif
                </td>
                <td class="py-2">{{ $r->is_active ? 'Да' : 'Нет' }}</td>
                <td class="py-2 text-right">
                    <a href="{{ route('admin.delivery-regions.edit', $r->id) }}" class="text-accent">Редактировать</a>
                    <form action="{{ route('admin.delivery-regions.destroy', $r->id) }}" method="POST" class="inline ml-2"
                          onsubmit="return confirm('Удалить регион?');">
                        @csrf @method('DELETE')
                        <button class="text-danger">Удалить</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-4 text-center text-muted">Регионов пока нет.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="mt-4">{{ $regions->links() }}</div>
@endsection
