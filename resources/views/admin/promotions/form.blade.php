@extends('admin.layout')

@section('title', $promotion->exists ? 'Редактирование акции' : 'Новая акция')

@section('content')
<h1 class="text-h3 font-bold">{{ $promotion->exists ? 'Редактирование акции' : 'Новая акция' }}</h1>

<form action="{{ $promotion->exists ? route('admin.promotions.update', $promotion->id) : route('admin.promotions.store') }}"
      method="POST" class="mt-6 space-y-4 max-w-2xl">
    @csrf
    @if ($promotion->exists)@method('PUT')@endif

    <div>
        <label class="block text-body-sm">Тип акции</label>
        <select name="kind" class="input-pill mt-1">
            <option value="temporary" @selected(old('kind', $promotion->kind) === 'temporary')>Временная акция</option>
            <option value="daily" @selected(old('kind', $promotion->kind) === 'daily')>Товар дня</option>
        </select>
        @error('kind')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-body-sm">Товар</label>
        <select name="product_id" class="input-pill mt-1">
            <option value="">— без привязки к товару —</option>
            @foreach ($products as $pr)
                <option value="{{ $pr->id }}" @selected(old('product_id', $promotion->product_id) == $pr->id)>
                    {{ $pr->name }} ({{ $pr->sku }})
                </option>
            @endforeach
        </select>
        @error('product_id')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-body-sm">Начало действия</label>
            <input type="datetime-local" name="starts_at"
                   value="{{ old('starts_at', $promotion->starts_at?->format('Y-m-d\TH:i')) }}"
                   class="input-pill mt-1" required>
            @error('starts_at')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-body-sm">Окончание действия</label>
            <input type="datetime-local" name="ends_at"
                   value="{{ old('ends_at', $promotion->ends_at?->format('Y-m-d\TH:i')) }}"
                   class="input-pill mt-1" required>
            @error('ends_at')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
    </div>

    <p class="text-caption text-muted">Заполните ровно одно: процент скидки ИЛИ фиксированную сумму.</p>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-body-sm">Скидка, %</label>
            <input type="number" name="discount_percent" min="1" max="99"
                   value="{{ old('discount_percent', $promotion->discount_percent) }}" class="input-pill mt-1">
            @error('discount_percent')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-body-sm">Скидка, ₽</label>
            <input type="number" name="discount_fixed" step="0.01" min="0.01"
                   value="{{ old('discount_fixed', $promotion->discount_fixed) }}" class="input-pill mt-1">
            @error('discount_fixed')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
    </div>

    <label class="block text-body-sm">
        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $promotion->is_published))>
        Опубликована
    </label>

    <div class="flex gap-2">
        <button class="btn-primary">Сохранить</button>
        <a href="{{ route('admin.promotions.index') }}" class="btn-secondary">Отмена</a>
    </div>
</form>
@endsection
