@extends('admin.layout')

@section('title', 'Сводка')

@section('content')
<h1 class="text-h3 font-bold">Сводка по магазину</h1>
<div class="mt-6 grid sm:grid-cols-3 gap-4">
    <div class="bg-canvas rounded-2xl p-6">
        <p class="text-body-sm text-ink-muted">Всего товаров</p>
        <p class="text-h3 font-bold">{{ $productsCount }}</p>
    </div>
    <div class="bg-canvas rounded-2xl p-6">
        <p class="text-body-sm text-ink-muted">Всего заказов</p>
        <p class="text-h3 font-bold">{{ $ordersCount }}</p>
    </div>
    <div class="bg-canvas rounded-2xl p-6">
        <p class="text-body-sm text-ink-muted">Новые заказы</p>
        <p class="text-h3 font-bold">{{ $newOrders }}</p>
    </div>
</div>

<div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-4 gap-4 text-body-sm">
    <a href="{{ route('admin.products.create') }}" class="bg-canvas rounded-2xl p-4 hover:shadow-card">
        <p class="font-semibold">+ Добавить товар</p>
        <p class="text-ink-muted mt-1">Создать карточку</p>
    </a>
    <a href="{{ route('admin.banners.create') }}" class="bg-canvas rounded-2xl p-4 hover:shadow-card">
        <p class="font-semibold">+ Добавить баннер</p>
        <p class="text-ink-muted mt-1">Анонс на главной</p>
    </a>
    <a href="{{ route('admin.orders.index') }}" class="bg-canvas rounded-2xl p-4 hover:shadow-card">
        <p class="font-semibold">Заказы в обработке</p>
        <p class="text-ink-muted mt-1">Управление статусами</p>
    </a>
    <a href="{{ route('admin.reviews.index') }}" class="bg-canvas rounded-2xl p-4 hover:shadow-card">
        <p class="font-semibold">Отзывы на модерации</p>
        <p class="text-ink-muted mt-1">Одобрить или отклонить</p>
    </a>
</div>
@endsection
