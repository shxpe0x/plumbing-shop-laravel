@extends('layouts.app')

@section('title', 'Plumbing.Shop — сантехника для дома и бизнеса')
@section('meta_description', 'Магазин сантехники Plumbing.Shop: смесители, раковины, унитазы, душевые системы и аксессуары с гарантией. Доставка по всей России, оплата онлайн или при получении.')

@section('content')
<section class="container-page py-10 md:py-16">
    <div class="bg-canvas-soft rounded-3xl px-6 sm:px-12 py-12 md:py-20 grid md:grid-cols-2 gap-10 items-center">
        <div>
            <h1 class="font-display uppercase">Сантехника, которая прослужит десятилетия</h1>
            <p class="mt-5 text-body-lg text-ink-muted max-w-lg">
                Подберите смесители, раковины, унитазы и душевые системы от проверенных брендов.
            </p>
            <a href="/catalog" class="btn-primary mt-8">Перейти в каталог</a>
        </div>
        <div class="aspect-[4/3] rounded-2xl bg-canvas border border-ink/10 overflow-hidden">
            <img src="{{ asset('images/hero.jpg') }}"
                 alt="Сантехника от проверенных брендов"
                 class="w-full h-full object-cover"
                 loading="eager"
                 decoding="async">
        </div>
    </div>
</section>

{{-- Популярные категории --}}
@php $cats = $popularCategories; @endphp
@if (! ($cats['failed'] ?? false) && count($cats['data']) > 0)
    <section class="container-page py-10">
        <h2 class="text-center font-display uppercase">Популярные категории</h2>
        <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ($cats['data'] as $c)
                <a href="/catalog/{{ $c->slug }}"
                   class="relative bg-canvas-soft rounded-2xl overflow-hidden hover:shadow-card transition aspect-[4/3] flex items-end group">
                    @if ($c->image_url)
                        <img src="{{ $c->image_url }}" alt="{{ $c->name }}"
                             class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
                        <span class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></span>
                    @endif
                    <span class="relative z-10 text-h4 font-bold {{ $c->image_url ? 'text-canvas' : '' }} p-6">{{ $c->name }}</span>
                </a>
            @endforeach
        </div>
    </section>
@elseif ($cats['failed'] ?? false)
    <section class="container-page py-6 text-body-sm text-amber-900 bg-amber-50 rounded-2xl">
        Не удалось загрузить блок «Популярные категории».
    </section>
@endif

{{-- Актуальные предложения --}}
@php $featured = $featured; @endphp
@if (! ($featured['failed'] ?? false) && count($featured['data']) > 0)
    <section class="container-page py-10">
        <h2 class="font-display uppercase">Актуальные предложения</h2>
        <ul class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach ($featured['data'] as $p)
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
                <li class="bg-canvas border border-ink/10 rounded-2xl p-4">
                    <a href="/product/{{ $p->slug }}">
                        @if ($imgUrl)
                            <img src="{{ $imgUrl }}" alt="{{ \Illuminate\Support\Str::limit($p->name, 125) }}"
                                 class="aspect-square w-full object-cover rounded-xl mb-3"
                                 loading="lazy"
                                 decoding="async"
                                 sizes="(max-width: 768px) 50vw, 25vw">
                        @else
                            <img src="{{ asset('images/no-image.jpg') }}" alt="{{ \Illuminate\Support\Str::limit($p->name, 125) }}" class="aspect-square w-full object-cover rounded-xl mb-3" loading="lazy" decoding="async">
                        @endif
                        <p class="font-semibold text-body-sm truncate">{{ $p->name }}</p>
                        <p class="mt-1 text-body-sm text-ink-muted">{{ $p->brand }}</p>
                        <p class="mt-2 font-bold">{{ number_format((float)$p->price, 2, ',', ' ') }} ₽</p>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@elseif ($featured['failed'] ?? false)
    <section class="container-page py-6 text-body-sm text-amber-900 bg-amber-50 rounded-2xl">
        Не удалось загрузить блок «Актуальные предложения».
    </section>
@endif

{{-- Новинки --}}
@php $news = $newProducts; @endphp
@if (! ($news['failed'] ?? false) && count($news['data']) > 0)
    <section class="container-page py-10">
        <h2 class="font-display uppercase">Новинки</h2>
        <ul class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach ($news['data'] as $p)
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
                <li class="bg-canvas border border-ink/10 rounded-2xl p-4">
                    <a href="/product/{{ $p->slug }}">
                        @if ($imgUrl)
                            <img src="{{ $imgUrl }}" alt="{{ \Illuminate\Support\Str::limit($p->name, 125) }}"
                                 class="aspect-square w-full object-cover rounded-xl mb-3"
                                 loading="lazy"
                                 decoding="async"
                                 sizes="(max-width: 768px) 50vw, 25vw">
                        @else
                            <img src="{{ asset('images/no-image.jpg') }}" alt="{{ \Illuminate\Support\Str::limit($p->name, 125) }}" class="aspect-square w-full object-cover rounded-xl mb-3" loading="lazy" decoding="async">
                        @endif
                        <p class="font-semibold text-body-sm truncate">{{ $p->name }}</p>
                        <p class="mt-1 text-body-sm text-ink-muted">{{ $p->brand }}</p>
                        <p class="mt-2 font-bold">{{ number_format((float)$p->price, 2, ',', ' ') }} ₽</p>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@elseif ($news['failed'] ?? false)    <section class="container-page py-6 text-body-sm text-amber-900 bg-amber-50 rounded-2xl">
        Не удалось загрузить блок «Новинки».
    </section>
@endif

{{-- Акции (Req 1.4 — скрываем целиком, если нет) --}}
@php $promos = $promotions; @endphp
@if (! ($promos['failed'] ?? false) && count($promos['data']) > 0)
    <section class="container-page py-10">
        <h2 class="font-display uppercase">Акции</h2>
        <ul class="mt-6 grid md:grid-cols-3 gap-4">
            @foreach ($promos['data'] as $promo)
                <li class="bg-accent-light rounded-2xl p-6">
                    <p class="text-body-sm">До: {{ optional($promo->ends_at)->format('d.m.Y') }}</p>
                    <p class="mt-2 font-bold">
                        @if ($promo->discount_percent)
                            Скидка {{ $promo->discount_percent }}%
                        @elseif ($promo->discount_fixed)
                            Скидка {{ number_format((float)$promo->discount_fixed, 2, ',', ' ') }} ₽
                        @endif
                    </p>
                </li>
            @endforeach
        </ul>
    </section>
@elseif ($promos['failed'] ?? false)
    <section class="container-page py-6 text-body-sm text-amber-900 bg-amber-50 rounded-2xl">
        Не удалось загрузить блок «Акции».
    </section>
@endif

{{-- Что говорят наши клиенты (последние одобренные отзывы) --}}
@php $reviewsBlock = $latestReviews ?? ['data' => [], 'failed' => false]; @endphp
@if (! ($reviewsBlock['failed'] ?? false) && count($reviewsBlock['data']) > 0)
    <section class="container-page py-10">
        <div class="flex items-end justify-between flex-wrap gap-3">
            <h2 class="font-display uppercase">Что говорят наши клиенты</h2>
            <a href="/reviews" class="text-body-sm text-accent hover:underline">Все отзывы →</a>
        </div>
        <ul class="mt-6 grid md:grid-cols-3 gap-4">
            @foreach ($reviewsBlock['data'] as $review)
                <li class="bg-canvas border border-ink/10 rounded-2xl p-6">
                    <div class="flex items-center gap-1 text-amber-500" aria-label="Оценка {{ $review->rating }} из 5">
                        @for ($i = 1; $i <= 5; $i++)
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="{{ $i <= $review->rating ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linejoin="round" d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.62L12 2 9.19 8.62 2 9.24l5.46 4.73L5.82 21z"/>
                            </svg>
                        @endfor
                    </div>
                    <p class="mt-3 text-body-sm">«{{ \Illuminate\Support\Str::limit($review->text, 200) }}»</p>
                    <p class="mt-3 text-body-sm font-semibold">{{ $review->user?->full_name ?? 'Покупатель' }}</p>
                    <p class="text-caption text-ink-muted">{{ optional($review->created_at)->format('d.m.Y') }}</p>
                </li>
            @endforeach
        </ul>
    </section>
@endif

{{-- Полезное для дома (последние посты блога) --}}
@php $postsBlock = $latestPosts ?? ['data' => [], 'failed' => false]; @endphp
@if (! ($postsBlock['failed'] ?? false) && count($postsBlock['data']) > 0)
    <section class="container-page py-10">
        <div class="flex items-end justify-between flex-wrap gap-3">
            <h2 class="font-display uppercase">Полезное для дома</h2>
            <a href="/blog" class="text-body-sm text-accent hover:underline">Все статьи →</a>
        </div>
        <ul class="mt-6 grid md:grid-cols-3 gap-4">
            @foreach ($postsBlock['data'] as $post)
                <li class="bg-canvas border border-ink/10 rounded-2xl overflow-hidden">
                    <a href="/blog/{{ $post->slug }}">
                        @if (! empty($post->cover_image_url))
                            <img src="{{ $post->cover_image_url }}" alt="{{ \Illuminate\Support\Str::limit($post->title, 125) }}"
                                 class="aspect-[16/9] w-full object-cover" loading="lazy">
                        @else
                            <div class="aspect-[16/9] bg-canvas-soft"></div>
                        @endif
                        <div class="p-5">
                            <p class="text-caption text-ink-muted">{{ optional($post->published_at)->format('d.m.Y') }}</p>
                            <p class="mt-1 font-semibold">{{ $post->title }}</p>
                            <p class="mt-2 text-body-sm text-ink-muted line-clamp-3">
                                {{ \Illuminate\Support\Str::limit(strip_tags($post->body), 160) }}
                            </p>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

{{-- Баннеры --}}
@php $banners = $banners; @endphp
@if (! ($banners['failed'] ?? false) && count($banners['data']) > 0)
    <section class="container-page py-10">
        <ul class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($banners['data'] as $b)
                @php
                    $bp = $b->image_path ?? '';
                    $bUrl = $bp ? (\Illuminate\Support\Str::startsWith($bp, ['http://','https://']) ? $bp : asset('storage/'.$bp)) : null;
                @endphp
                <li>
                    <a href="{{ $b->link_url ?: '#' }}" class="block aspect-[16/9] rounded-2xl bg-canvas-soft overflow-hidden relative">
                        @if ($bUrl)
                            <img src="{{ $bUrl }}" alt="{{ $b->title }}" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                            <span class="relative block p-6 bg-ink/40 text-canvas h-full">
                                <p class="font-bold text-h4">{{ $b->title }}</p>
                            </span>
                        @else
                            <p class="font-bold p-6">{{ $b->title }}</p>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

@if (! auth()->check())
<section class="container-page py-12">
    <div class="bg-accent-light rounded-3xl p-8 md:p-12 text-center">
        <h2 class="font-display uppercase">Создайте личный кабинет</h2>
        <p class="mt-3 text-body-lg max-w-2xl mx-auto">
            Сохраняйте товары в избранное, отслеживайте статус заказов и получайте персональные скидки.
        </p>
        <a href="{{ route('auth.register.show') }}" class="btn-primary mt-6 inline-block">Зарегистрироваться</a>
    </div>
</section>
@endif
@endsection
