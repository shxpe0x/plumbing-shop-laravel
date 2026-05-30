@extends('layouts.app')

@section('title', ($category?->name ?? 'Каталог').' — Plumbing.Shop')
@section('meta_description', 'Каталог сантехники Plumbing.Shop — смесители, раковины, унитазы, душевые системы и аксессуары с фильтрами по бренду, цене и наличию.')

@section('content')
<section class="container-page py-8 md:py-12">
    <h1 class="font-display uppercase">{{ $category?->name ?? 'Каталог товаров' }}</h1>

    @if ($filterError)
        <div role="alert" class="mt-4 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-body-sm text-amber-900">
            {{ $filterError }}
        </div>
    @endif

    <div class="grid lg:grid-cols-[260px_1fr] gap-8 mt-6">
        {{-- Боковая панель: категории и фильтры (Req 3.1, 3.3) --}}
        <aside class="space-y-6">
            <nav aria-label="Категории">
                <p class="text-caption uppercase tracking-wider text-ink-muted">Категории</p>
                <ul class="mt-3 space-y-1">
                    <li><a href="/catalog" class="text-body-sm hover:text-accent">Все товары</a></li>
                    @foreach ($topCategories as $c)
                        <li>
                            <a href="/catalog/{{ $c->slug }}"
                               class="text-body-sm hover:text-accent {{ $category?->id === $c->id ? 'text-accent font-semibold' : '' }}">
                                {{ $c->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <form method="GET" action="{{ url()->current() }}" class="space-y-4">
                @if ($sort)<input type="hidden" name="sort" value="{{ $sort->value }}">@endif
                @if (request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif

                <fieldset>
                    <legend class="text-caption uppercase tracking-wider text-ink-muted">Цена, ₽</legend>
                    <div class="grid grid-cols-2 gap-2 mt-2">
                        <input type="number" name="pmin" min="0" max="9999999" step="1"
                               value="{{ request('pmin') }}" class="input-pill" placeholder="от">
                        <input type="number" name="pmax" min="0" max="9999999" step="1"
                               value="{{ request('pmax') }}" class="input-pill" placeholder="до">
                    </div>
                </fieldset>

                <fieldset>
                    <legend class="text-caption uppercase tracking-wider text-ink-muted">Наличие</legend>
                    <label class="block text-body-sm mt-2">
                        <input type="checkbox" name="availability[]" value="in_stock"
                               @checked(in_array('in_stock', $filters->availability, true))> В наличии
                    </label>
                    <label class="block text-body-sm">
                        <input type="checkbox" name="availability[]" value="on_order"
                               @checked(in_array('on_order', $filters->availability, true))> Под заказ
                    </label>
                </fieldset>

                <button type="submit" class="btn-outline w-full">Применить</button>
                <a href="{{ $category ? '/catalog/'.$category->slug : '/catalog' }}"
                   class="block text-center text-body-sm text-ink-muted hover:text-accent">
                    Сбросить фильтры
                </a>
            </form>
        </aside>

        {{-- Основная колонка --}}
        <div>
            {{-- Поиск внутри каталога (Req 9.1, 9.3) --}}
            <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap gap-2 mb-4" role="search">
                @foreach (request()->except(['q','page']) as $k => $v)
                    @if (is_array($v))
                        @foreach ($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach
                    @else
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endif
                @endforeach
                <input type="search" name="q" value="{{ request('q') }}"
                       placeholder="Поиск в каталоге по названию, артикулу, бренду..."
                       class="input-pill flex-1 min-w-[220px]"
                       maxlength="100">
                <button type="submit" class="btn-primary">Найти</button>
                @if (request('q'))
                    <a href="{{ url()->current() }}" class="btn-outline">Очистить поиск</a>
                @endif
            </form>

            {{-- Тулбар сортировки (Req 3.4) --}}
            <form method="GET" class="flex flex-wrap items-center gap-3">
                @foreach (request()->except(['sort','page']) as $k => $v)
                    @if (is_array($v))
                        @foreach ($v as $vv)<input type="hidden" name="{{ $k }}[]" value="{{ $vv }}">@endforeach
                    @else
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endif
                @endforeach
                <label for="sort" class="text-body-sm text-ink-muted">Сортировка:</label>
                <select id="sort" name="sort" onchange="this.form.submit()" class="rounded-pill border border-ink/20 px-3 py-2 text-body-sm">
                    <option value="newest"     @selected($sort->value === 'newest')>По новизне</option>
                    <option value="popularity" @selected($sort->value === 'popularity')>По популярности</option>
                    <option value="price_asc"  @selected($sort->value === 'price_asc')>По цене ↑</option>
                    <option value="price_desc" @selected($sort->value === 'price_desc')>По цене ↓</option>
                </select>
            </form>

            @if ($products->total() === 0)
                {{-- Пустой результат (Req 3.7 / 9.6) --}}
                <div class="mt-8 rounded-2xl bg-canvas-soft px-6 py-12 text-center">
                    @if (request('q'))
                        <p class="text-body">По запросу «{{ request('q') }}» ничего не найдено.</p>
                    @else
                        <p class="text-body">Товары не найдены.</p>
                    @endif
                    <a href="{{ $category ? '/catalog/'.$category->slug : '/catalog' }}" class="btn-outline mt-4 inline-block">
                        Сбросить фильтры
                    </a>
                </div>
            @else
                @if (request('q'))
                    <p class="mt-4 text-body-sm text-ink-muted">
                        Найдено по запросу «{{ request('q') }}»: {{ $products->total() }} {{ trans_choice('товар|товара|товаров', $products->total()) }}
                    </p>
                @endif

                <ul class="mt-6 grid grid-cols-2 md:grid-cols-3 gap-4">
                    @foreach ($products as $p)
                        @php
                            $img = $p->images->first();
                            $imgUrl = null;
                            if ($img) {
                                $path = $img->path ?? '';
                                $imgUrl = \Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])
                                    ? $path
                                    : asset('storage/'.$path);
                            }
                        @endphp
                        <li class="bg-canvas border border-ink/10 rounded-2xl p-4 hover:shadow-card">
                            <a href="/product/{{ $p->slug }}" class="block">
                                @if ($imgUrl)
                                    <img src="{{ $imgUrl }}" alt="{{ \Illuminate\Support\Str::limit($p->name, 125) }}"
                                         class="aspect-square w-full object-cover rounded-xl mb-3" loading="lazy">
                                @else
                                    <img src="{{ asset('images/no-image.jpg') }}"
                                         alt="{{ \Illuminate\Support\Str::limit($p->name, 125) }}"
                                         class="aspect-square w-full object-cover rounded-xl mb-3" loading="lazy">
                                @endif
                                <p class="font-semibold">{{ $p->name }}</p>
                                <p class="text-body-sm text-ink-muted mt-1">{{ $p->brand }}</p>
                                <p class="mt-2 text-h4 font-bold">{{ number_format((float)$p->price, 2, ',', ' ') }} ₽</p>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-8">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</section>
@endsection
