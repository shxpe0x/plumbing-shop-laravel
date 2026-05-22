@extends('admin.layout')

@section('title', $category->exists ? 'Редактирование категории' : 'Новая категория')

@section('content')
<h1 class="text-h3 font-bold">{{ $category->exists ? 'Редактирование категории' : 'Новая категория' }}</h1>

<form action="{{ $category->exists ? route('admin.categories.update', $category->id) : route('admin.categories.store') }}"
      method="POST" class="mt-6 space-y-4 max-w-2xl">
    @csrf
    @if ($category->exists)@method('PUT')@endif

    <div>
        <label class="block text-body-sm">Название</label>
        <input name="name" value="{{ old('name', $category->name) }}" class="input-pill mt-1" required>
        @error('name')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-body-sm">Родительская категория</label>
        <select name="parent_id" class="input-pill mt-1">
            <option value="">— верхний уровень —</option>
            @foreach ($parents as $p)
                <option value="{{ $p->id }}" @selected(old('parent_id', $category->parent_id) == $p->id)>
                    {{ $p->name }}
                </option>
            @endforeach
        </select>
        @error('parent_id')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-body-sm">Позиция (sort_order)</label>
        <input name="position" type="number" min="0" max="9999"
               value="{{ old('position', $category->position ?? 0) }}" class="input-pill mt-1">
        @error('position')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div class="flex gap-2">
        <button class="btn-primary">Сохранить</button>
        <a href="{{ route('admin.categories.index') }}" class="btn-secondary">Отмена</a>
    </div>
</form>
@endsection
