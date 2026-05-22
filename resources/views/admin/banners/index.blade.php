@extends('admin.layout')

@section('title', 'Баннеры')

@section('content')
<div class="flex items-center justify-between flex-wrap gap-3">
    <h1 class="text-h3 font-bold">Баннеры главной страницы</h1>
    <a href="{{ route('admin.banners.create') }}" class="btn-primary">+ Добавить баннер</a>
</div>

<table class="mt-6 w-full text-body-sm">
    <thead>
        <tr class="text-left border-b">
            <th class="py-2 w-32">Изображение</th>
            <th class="py-2">Заголовок</th>
            <th class="py-2">Ссылка</th>
            <th class="py-2">Позиция</th>
            <th class="py-2">Опубликован</th>
            <th class="py-2 w-32 text-right">Действия</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($banners as $b)
            @php
                $bp = $b->image_path ?? '';
                $bUrl = $bp ? (\Illuminate\Support\Str::startsWith($bp, ['http://','https://']) ? $bp : asset('storage/'.$bp)) : null;
            @endphp
            <tr class="border-b">
                <td class="py-2">
                    @if ($bUrl)
                        <img src="{{ $bUrl }}" class="w-24 h-16 object-cover rounded" alt="">
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
                <td class="py-2 font-medium">{{ $b->title }}</td>
                <td class="py-2 text-muted">{{ $b->link_url }}</td>
                <td class="py-2">{{ $b->position }}</td>
                <td class="py-2">{{ $b->is_published ? 'Да' : 'Нет' }}</td>
                <td class="py-2 text-right">
                    <a href="{{ route('admin.banners.edit', $b->id) }}" class="text-accent">Редактировать</a>
                    <form action="{{ route('admin.banners.destroy', $b->id) }}" method="POST" class="inline ml-2"
                          onsubmit="return confirm('Удалить баннер?');">
                        @csrf @method('DELETE')
                        <button class="text-danger">Удалить</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-4 text-center text-muted">Баннеров пока нет.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="mt-4">{{ $banners->links() }}</div>
@endsection
