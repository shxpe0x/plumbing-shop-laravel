@extends('admin.layout')

@section('title', 'Акции')

@section('content')
<div class="flex items-center justify-between flex-wrap gap-3">
    <h1 class="text-h3 font-bold">Акции и скидки</h1>
    <a href="{{ route('admin.promotions.create') }}" class="btn-primary">+ Добавить акцию</a>
</div>

<table class="mt-6 w-full text-body-sm">
    <thead>
        <tr class="text-left border-b">
            <th class="py-2">ID</th>
            <th class="py-2">Тип</th>
            <th class="py-2">Товар</th>
            <th class="py-2">Скидка</th>
            <th class="py-2">Период действия</th>
            <th class="py-2">Опубликована</th>
            <th class="py-2 w-32 text-right">Действия</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($promotions as $p)
            <tr class="border-b">
                <td class="py-2">{{ $p->id }}</td>
                <td class="py-2">{{ $p->kind === 'daily' ? 'Товар дня' : 'Временная' }}</td>
                <td class="py-2">{{ $p->product?->name ?? 'Без привязки' }}</td>
                <td class="py-2">
                    @if ($p->discount_percent !== null)
                        −{{ $p->discount_percent }}%
                    @elseif ($p->discount_fixed !== null)
                        −{{ number_format((float) $p->discount_fixed, 2, ',', ' ') }} ₽
                    @endif
                </td>
                <td class="py-2 text-muted">
                    {{ $p->starts_at?->format('d.m.Y') }} — {{ $p->ends_at?->format('d.m.Y') }}
                </td>
                <td class="py-2">{{ $p->is_published ? 'Да' : 'Нет' }}</td>
                <td class="py-2 text-right">
                    <a href="{{ route('admin.promotions.edit', $p->id) }}" class="text-accent">Редактировать</a>
                    <form action="{{ route('admin.promotions.destroy', $p->id) }}" method="POST" class="inline ml-2"
                          onsubmit="return confirm('Удалить акцию?');">
                        @csrf @method('DELETE')
                        <button class="text-danger">Удалить</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-4 text-center text-muted">Акций пока нет.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="mt-4">{{ $promotions->links() }}</div>
@endsection
