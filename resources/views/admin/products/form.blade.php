@extends('admin.layout')

@section('title', $product->exists ? 'Редактирование товара' : 'Новый товар')

@section('content')
@php
    $fieldLabels = [
        'name' => 'Название',
        'sku' => 'Артикул',
        'brand' => 'Бренд',
        'description' => 'Описание',
        'price' => 'Цена, ₽',
        'stock' => 'Остаток на складе',
        'material' => 'Материал',
        'color' => 'Цвет',
        'install_type' => 'Тип установки',
    ];
@endphp

<h1 class="text-h3 font-bold">{{ $product->exists ? 'Редактирование товара' : 'Новый товар' }}</h1>

<form action="{{ $product->exists ? route('admin.products.update', $product->id) : route('admin.products.store') }}"
      method="POST" enctype="multipart/form-data" class="mt-6 space-y-4 max-w-2xl">
    @csrf
    @if ($product->exists)@method('PUT')@endif

    @foreach (['name','sku','brand','description','price','stock','material','color','install_type'] as $field)
        <div>
            <label class="block text-body-sm">{{ $fieldLabels[$field] ?? $field }}</label>
            @if ($field === 'description')
                <textarea name="{{ $field }}" rows="5" class="input-pill mt-1">{{ old($field, $product->$field) }}</textarea>
            @else
                <input name="{{ $field }}" value="{{ old($field, $product->$field) }}" class="input-pill mt-1">
            @endif
            @error($field)<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
    @endforeach

    <div>
        <label class="block text-body-sm">Категория</label>
        <select name="category_id" class="input-pill mt-1">
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>
                    @if ($c->parent_id) — @endif{{ $c->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-body-sm">Подкатегория (опционально)</label>
        <select name="subcategory_id" class="input-pill mt-1">
            <option value="">— не выбрано —</option>
            @foreach ($categories as $c)
                @if ($c->parent_id)
                    <option value="{{ $c->id }}" @selected(old('subcategory_id', $product->subcategory_id) == $c->id)>
                        {{ $c->name }}
                    </option>
                @endif
            @endforeach
        </select>
    </div>

    <div>
        <label class="block text-body-sm">Наличие</label>
        <select name="availability" class="input-pill mt-1">
            <option value="in_stock" @selected(old('availability', $product->availability) === 'in_stock')>В наличии</option>
            <option value="on_order" @selected(old('availability', $product->availability) === 'on_order')>Под заказ</option>
        </select>
    </div>

    <label class="block text-body-sm">
        <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $product->is_published))>
        Опубликован на сайте
    </label>

    {{-- Загрузка фотографий товара (Req 13.2, 13.3, 20.7, 20.8) --}}
    <div class="border-t pt-4">
        <h2 class="text-h4 font-semibold">Фотографии</h2>
        <p class="mt-1 text-caption text-muted">JPEG / PNG / WEBP, до 5 МБ, 200×200..4000×4000 пикселей, не более 10 штук на товар.</p>

        @if ($product->exists && $product->images->isNotEmpty())
            <ul class="mt-3 grid grid-cols-3 gap-2">
                @foreach ($product->images as $img)
                    @php
                        $url = $img->external_url ?: ($img->path ? asset('storage/'.$img->path) : null);
                    @endphp
                    <li class="relative">
                        @if ($url)
                            <img src="{{ $url }}" alt="{{ $img->alt }}" class="w-full h-32 object-cover rounded">
                        @else
                            <div class="w-full h-32 bg-canvas-soft rounded"></div>
                        @endif
                        <span class="absolute top-1 left-1 bg-ink/70 text-canvas text-caption px-2 rounded">
                            #{{ $img->position }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif

        <input type="file" name="photos[]" multiple
               accept="image/jpeg,image/png,image/webp"
               class="mt-3 block">
        @error('photos')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        @foreach ($errors->get('photos.*') as $field => $messages)
            @foreach ($messages as $msg)
                <p class="mt-1 text-caption text-danger">Файл #{{ (int) explode('.', $field)[1] + 1 }}: {{ $msg }}</p>
            @endforeach
        @endforeach
    </div>

    <div class="flex gap-2">
        <button class="btn-primary">Сохранить</button>
        <a href="{{ route('admin.products.index') }}" class="btn-secondary">Отмена</a>
    </div>
</form>
@endsection
