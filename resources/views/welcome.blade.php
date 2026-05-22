@extends('layouts.app')

@section('title', 'Plumbing.Shop — сантехника для дома и бизнеса')
@section('meta_description', 'Магазин сантехники Plumbing.Shop: смесители, раковины, унитазы, душевые системы и аксессуары с гарантией. Доставка по всей России, оплата онлайн или при получении.')

@section('content')
{{-- Hero (Req 1.1, 1.2) --}}
<section class="container-page py-10 md:py-16">
    <div class="bg-canvas-soft rounded-3xl px-6 sm:px-12 py-12 md:py-20 grid md:grid-cols-2 gap-10 items-center">
        <div>
            <h1 class="font-display uppercase">
                Сантехника, которая прослужит десятилетия
            </h1>
            <p class="mt-5 text-body-lg text-ink-muted max-w-lg">
                Подберите смесители, раковины, унитазы и душевые системы от проверенных брендов.
                Доставка по России, гарантия от производителя, оплата при получении.
            </p>
            <a href="/catalog" class="btn-primary mt-8">Перейти в каталог</a>
            <dl class="mt-10 grid grid-cols-3 gap-6 max-w-lg">
                <div><dt class="text-h4 font-bold">200+</dt><dd class="text-body-sm text-ink-muted">мировых брендов</dd></div>
                <div class="border-x border-ink/10 px-4"><dt class="text-h4 font-bold">2 000+</dt><dd class="text-body-sm text-ink-muted">товаров</dd></div>
                <div><dt class="text-h4 font-bold">30 000+</dt><dd class="text-body-sm text-ink-muted">довольных клиентов</dd></div>
            </dl>
        </div>
        <div class="aspect-[4/3] rounded-2xl bg-canvas border border-ink/10 grid place-items-center text-ink-muted">
            <span class="text-body-sm">Hero-изображение</span>
        </div>
    </div>
</section>

{{-- Заглушка популярных категорий (Req 1.1.4) --}}
<section class="container-page py-12">
    <h2 class="text-center font-display uppercase">Популярные категории</h2>
    <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
        @foreach (['Смесители', 'Раковины', 'Унитазы', 'Душевые системы'] as $category)
            <a href="/catalog/{{ \Illuminate\Support\Str::slug($category) }}"
               class="bg-canvas-soft rounded-2xl p-8 hover:shadow-card transition aspect-[4/3] flex items-end">
                <span class="text-h4 font-bold">{{ $category }}</span>
            </a>
        @endforeach
    </div>
</section>
@endsection
