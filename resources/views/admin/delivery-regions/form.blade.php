@extends('admin.layout')

@section('title', $region->exists ? 'Редактирование региона' : 'Новый регион')

@section('content')
<h1 class="text-h3 font-bold">{{ $region->exists ? 'Редактирование региона' : 'Новый регион' }}</h1>

@if ($limitReached ?? false)
    <p class="mt-4 text-danger">Лимит регионов достигнут (1000). Удалите неиспользуемые перед добавлением.</p>
@endif

<form action="{{ $region->exists ? route('admin.delivery-regions.update', $region->id) : route('admin.delivery-regions.store') }}"
      method="POST" class="mt-6 space-y-4 max-w-2xl">
    @csrf
    @if ($region->exists)@method('PUT')@endif

    <div>
        <label class="block text-body-sm">Название</label>
        <input name="name" value="{{ old('name', $region->name) }}" class="input-pill mt-1" required>
        @error('name')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-body-sm">Тариф, ₽ (0..1 000 000, до 2 знаков)</label>
        <input type="number" name="tariff" step="0.01" min="0" max="1000000"
               value="{{ old('tariff', $region->tariff ?? 0) }}" class="input-pill mt-1" required>
        @error('tariff')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-body-sm">Срок мин. (дни 1..14)</label>
            <input type="number" name="delivery_days_min" min="1" max="14"
                   value="{{ old('delivery_days_min', $region->delivery_days_min) }}" class="input-pill mt-1">
            @error('delivery_days_min')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-body-sm">Срок макс. (дни 1..14)</label>
            <input type="number" name="delivery_days_max" min="1" max="14"
                   value="{{ old('delivery_days_max', $region->delivery_days_max) }}" class="input-pill mt-1">
            @error('delivery_days_max')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
    </div>

    <label class="block text-body-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $region->is_active ?? true))>
        Активен
    </label>

    <div class="flex gap-2">
        <button class="btn-primary">Сохранить</button>
        <a href="{{ route('admin.delivery-regions.index') }}" class="btn-secondary">Отмена</a>
    </div>
</form>
@endsection
