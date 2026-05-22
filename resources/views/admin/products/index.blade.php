@extends('admin.layout')

@section('title', 'Товары')

@section('content')
<div class="flex items-center justify-between flex-wrap gap-3">
    <h1 class="text-h3 font-bold">Товары каталога</h1>
    <a href="{{ route('admin.products.create') }}" class="btn-primary">+ Добавить товар</a>
</div>

<table class="w-full mt-6 text-body-sm bg-canvas rounded-2xl overflow-hidden">
    <thead class="text-left bg-canvas-soft">
        <tr>
            <th class="p-3">Артикул</th>
            <th class="p-3">Название</th>
            <th class="p-3">Бренд</th>
            <th class="p-3">Цена</th>
            <th class="p-3">Остаток</th>
            <th class="p-3">Опубликован</th>
            <th class="p-3 text-right">Действия</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($products as $p)
            <tr class="border-t">
                <td class="p-3">{{ $p->sku }}</td>
                <td class="p-3">{{ $p->name }}</td>
                <td class="p-3">{{ $p->brand }}</td>
                <td class="p-3">{{ number_format((float)$p->price, 2, ',', ' ') }} ₽</td>
                <td class="p-3">{{ $p->stock }}</td>
                <td class="p-3">{{ $p->is_published ? 'Да' : 'Нет' }}</td>
                <td class="p-3 text-right space-x-2">
                    <a href="{{ route('admin.products.edit', $p->id) }}" class="text-accent hover:underline">Редактировать</a>
                    <form action="{{ route('admin.products.destroy', $p->id) }}" method="POST" class="inline"
                          onsubmit="return confirm('Удалить товар?');">
                        @csrf @method('DELETE')
                        <button class="text-danger hover:underline">Удалить</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="mt-6">{{ $products->links() }}</div>
@endsection
