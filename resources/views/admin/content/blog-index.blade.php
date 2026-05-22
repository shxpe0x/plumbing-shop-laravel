@extends('admin.layout')

@section('title', 'Статьи блога')

@section('content')
@php
    $catLabels = [
        'choice' => 'Выбор сантехники',
        'installation' => 'Установка',
        'care' => 'Уход',
        'repair' => 'Ремонт',
        'comparison' => 'Сравнения товаров',
    ];
@endphp

<div class="flex items-center justify-between flex-wrap gap-3">
    <h1 class="text-h3 font-bold">Статьи блога</h1>
    <a href="{{ route('admin.blog.create') }}" class="btn-primary">+ Добавить статью</a>
</div>

<table class="w-full mt-6 text-body-sm bg-canvas rounded-2xl overflow-hidden">
    <thead class="bg-canvas-soft text-left">
        <tr>
            <th class="p-3">Заголовок</th>
            <th class="p-3">Категория</th>
            <th class="p-3">Опубликована</th>
            <th class="p-3 text-right">Действия</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($posts as $p)
            <tr class="border-t">
                <td class="p-3">{{ $p->title }}</td>
                <td class="p-3">{{ $catLabels[$p->category] ?? $p->category }}</td>
                <td class="p-3">{{ $p->is_published ? 'Да' : 'Нет' }}</td>
                <td class="p-3 text-right space-x-2">
                    <a href="{{ route('admin.blog.edit', $p->id) }}" class="text-accent hover:underline">Редактировать</a>
                    <form action="{{ route('admin.blog.destroy', $p->id) }}" method="POST" class="inline"
                          onsubmit="return confirm('Удалить статью?');">
                        @csrf @method('DELETE')
                        <button class="text-danger hover:underline">Удалить</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="mt-6">{{ $posts->links() }}</div>
@endsection
