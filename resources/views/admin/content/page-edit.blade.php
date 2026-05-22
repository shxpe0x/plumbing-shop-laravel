@extends('admin.layout')

@section('title', 'Страница: '.$page->title)

@section('content')
<h1 class="text-h3 font-bold">Страница «{{ $page->slug }}»</h1>

<form action="{{ route('admin.pages.update', $page->slug) }}" method="POST" class="mt-6 space-y-4 max-w-3xl">
    @csrf @method('PUT')
    <div>
        <label class="block text-body-sm">Заголовок (1–200 символов)</label>
        <input name="title" value="{{ old('title', $page->title) }}" class="input-pill mt-1" minlength="1" maxlength="200">
        @error('title')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="block text-body-sm">Meta Title (30–60 символов)</label>
        <input name="meta_title" value="{{ old('meta_title', $page->meta_title) }}" class="input-pill mt-1" minlength="30" maxlength="60">
        @error('meta_title')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="block text-body-sm">Meta Description (70–160 символов)</label>
        <textarea name="meta_description" rows="3" class="input-pill mt-1" minlength="70" maxlength="160">{{ old('meta_description', $page->meta_description) }}</textarea>
        @error('meta_description')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="block text-body-sm">Содержимое страницы (HTML, до 50 000 символов)</label>
        <textarea name="body" rows="20" class="input-pill mt-1" maxlength="50000">{{ old('body', $page->body) }}</textarea>
        @error('body')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>
    <label class="block text-body-sm">
        <input type="checkbox" name="is_published" value="1" @checked($page->is_published)>
        Опубликована
    </label>

    <div class="flex gap-2">
        <button class="btn-primary">Сохранить</button>
        <a href="{{ route('admin.pages.index') }}" class="btn-secondary">Отмена</a>
    </div>
</form>
@endsection
