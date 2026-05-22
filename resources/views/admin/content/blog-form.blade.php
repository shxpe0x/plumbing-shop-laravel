@extends('admin.layout')

@section('title', $post->exists ? 'Статья: '.$post->title : 'Новая статья')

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

<h1 class="text-h3 font-bold">{{ $post->exists ? 'Редактирование статьи' : 'Новая статья' }}</h1>

<form action="{{ $post->exists ? route('admin.blog.update', $post->id) : route('admin.blog.store') }}"
      method="POST" class="mt-6 space-y-4 max-w-3xl">
    @csrf
    @if ($post->exists)@method('PUT')@endif

    <div>
        <label class="block text-body-sm">Заголовок (1–200 символов)</label>
        <input name="title" value="{{ old('title', $post->title) }}" class="input-pill mt-1" minlength="1" maxlength="200">
        @error('title')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="block text-body-sm">Категория</label>
        <select name="category" class="input-pill mt-1">
            @foreach (\App\Modules\Content\Models\BlogPost::CATEGORIES as $c)
                <option value="{{ $c }}" @selected(old('category', $post->category) === $c)>{{ $catLabels[$c] ?? $c }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-body-sm">Текст статьи (до 50 000 символов)</label>
        <textarea name="body" rows="20" class="input-pill mt-1" maxlength="50000">{{ old('body', $post->body) }}</textarea>
        @error('body')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>
    <label class="block text-body-sm">
        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $post->is_published))>
        Опубликовать сразу
    </label>

    <div class="flex gap-2">
        <button class="btn-primary">Сохранить</button>
        <a href="{{ route('admin.blog.index') }}" class="btn-secondary">Отмена</a>
    </div>
</form>
@endsection
