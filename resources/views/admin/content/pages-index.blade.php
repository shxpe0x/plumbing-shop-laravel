@extends('admin.layout')

@section('title', 'Информационные страницы')

@section('content')
<h1 class="text-h3 font-bold">Информационные страницы</h1>
<table class="w-full mt-6 text-body-sm bg-canvas rounded-2xl overflow-hidden">
    <thead class="bg-canvas-soft text-left">
        <tr>
            <th class="p-3">URL-идентификатор</th>
            <th class="p-3">Заголовок</th>
            <th class="p-3">Опубликована</th>
            <th class="p-3 text-right">Действия</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($pages as $p)
        <tr class="border-t">
            <td class="p-3">{{ $p->slug }}</td>
            <td class="p-3">{{ $p->title }}</td>
            <td class="p-3">{{ $p->is_published ? 'Да' : 'Нет' }}</td>
            <td class="p-3 text-right">
                <a href="{{ route('admin.pages.edit', $p->slug) }}" class="text-accent hover:underline">Редактировать</a>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@if ($pages->isEmpty())
    <p class="mt-6 text-body-sm text-ink-muted">Страницы будут созданы автоматически при первом сохранении.</p>
@endif
@endsection
