@extends('admin.layout')

@section('title', $banner->exists ? 'Редактирование баннера' : 'Новый баннер')

@section('content')
<h1 class="text-h3 font-bold">{{ $banner->exists ? 'Редактирование баннера' : 'Новый баннер' }}</h1>

<form action="{{ $banner->exists ? route('admin.banners.update', $banner->id) : route('admin.banners.store') }}"
      method="POST" enctype="multipart/form-data" class="mt-6 space-y-4 max-w-2xl">
    @csrf
    @if ($banner->exists)@method('PUT')@endif

    <div>
        <label class="block text-body-sm">Заголовок</label>
        <input name="title" value="{{ old('title', $banner->title) }}" class="input-pill mt-1" required>
        @error('title')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-body-sm">Подзаголовок</label>
        <input name="subtitle" value="{{ old('subtitle', $banner->subtitle) }}" class="input-pill mt-1">
        @error('subtitle')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-body-sm">Ссылка для перехода</label>
        <input name="link_url" value="{{ old('link_url', $banner->link_url) }}" class="input-pill mt-1" placeholder="https://...">
        @error('link_url')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-body-sm">Позиция (порядок отображения)</label>
        <input name="position" type="number" min="0" max="9999"
               value="{{ old('position', $banner->position ?? 0) }}" class="input-pill mt-1">
    </div>

    <div>
        <label class="block text-body-sm">Изображение (JPEG / PNG / WEBP, до 5 МБ)</label>
        @if ($banner->exists && $banner->image_path)
            @php
                $bp = $banner->image_path;
                $bUrl = \Illuminate\Support\Str::startsWith($bp, ['http://','https://']) ? $bp : asset('storage/'.$bp);
            @endphp
            <img src="{{ $bUrl }}" class="mt-2 w-64 h-40 object-cover rounded" alt="">
        @endif
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="mt-2 block">
        @error('image')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <label class="block text-body-sm">
        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $banner->is_published))>
        Опубликован
    </label>

    <div class="flex gap-2">
        <button class="btn-primary">Сохранить</button>
        <a href="{{ route('admin.banners.index') }}" class="btn-secondary">Отмена</a>
    </div>
</form>
@endsection
