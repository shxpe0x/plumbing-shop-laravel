@extends('admin.layout')

@section('title', 'Категории каталога')

@section('content')
<div class="flex items-center justify-between flex-wrap gap-3">
    <h1 class="text-h3 font-bold">Категории каталога</h1>
    <a href="{{ route('admin.categories.create') }}" class="btn-primary">+ Добавить категорию</a>
</div>

<form method="GET" class="mt-4 flex gap-2 flex-wrap">
    <select name="level" class="input-pill">
        <option value="">Все уровни</option>
        <option value="top" @selected($level === 'top')>Только верхний уровень</option>
        <option value="sub" @selected($level === 'sub')>Только подкатегории</option>
    </select>
    <button class="btn-secondary">Применить фильтр</button>
</form>

<table class="mt-6 w-full text-body-sm">
    <thead>
        <tr class="text-left border-b">
            <th class="py-2">ID</th>
            <th class="py-2">Название</th>
            <th class="py-2">Родитель</th>
            <th class="py-2">URL-идентификатор</th>
            <th class="py-2">Позиция</th>
            <th class="py-2 w-32 text-right">Действия</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($categories as $c)
            <tr class="border-b">
                <td class="py-2">{{ $c->id }}</td>
                <td class="py-2 font-medium">{{ $c->name }}</td>
                <td class="py-2">{{ $c->parent?->name ?? '—' }}</td>
                <td class="py-2 text-muted">{{ $c->slug }}</td>
                <td class="py-2">{{ $c->position }}</td>
                <td class="py-2 text-right">
                    <a href="{{ route('admin.categories.edit', $c->id) }}" class="text-accent">Редактировать</a>
                    <form action="{{ route('admin.categories.destroy', $c->id) }}" method="POST" class="inline ml-2"
                          onsubmit="return confirm('Удалить категорию?');">
                        @csrf @method('DELETE')
                        <button class="text-danger">Удалить</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-4 text-center text-muted">Категорий пока нет.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="mt-4">{{ $categories->links() }}</div>
@endsection
