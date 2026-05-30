@extends('layouts.app')

@section('title', e($product->name).' — Plumbing.Shop')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($product->description ?? ''), 155).' — товар интернет-магазина Plumbing.Shop с гарантией от производителя.')

@section('content')
<section class="container-page py-8 md:py-12">
    <nav class="text-body-sm text-ink-muted mb-4" aria-label="Хлебные крошки">
        <a href="/" class="hover:text-accent">Главная</a> /
        <a href="/catalog" class="hover:text-accent">Каталог</a>
        @if ($product->category) /
            <a href="/catalog/{{ $product->category->slug }}" class="hover:text-accent">{{ $product->category->name }}</a>
        @endif
    </nav>

    <div class="grid md:grid-cols-2 gap-8">
        {{-- Галерея --}}
        <div class="aspect-square rounded-2xl bg-canvas-soft border border-ink/10 grid place-items-center text-ink-muted overflow-hidden">
            @if ($product->images->isNotEmpty())
                @php
                    $firstImg = $product->images->first();
                    $firstPath = $firstImg->path ?? '';
                    $firstUrl = \Illuminate\Support\Str::startsWith($firstPath, ['http://', 'https://'])
                        ? $firstPath
                        : \Illuminate\Support\Facades\Storage::url($firstPath);
                @endphp
                <img src="{{ $firstUrl }}"
                     alt="{{ mb_substr($product->name, 0, 125) }}" class="object-cover w-full h-full">
            @else
                <img src="{{ asset('images/no-image.jpg') }}"
                     alt="{{ mb_substr($product->name, 0, 125) }}" class="object-cover w-full h-full">
            @endif
        </div>

        {{-- Описание --}}
        <div>
            <h1 class="font-display">{{ $product->name }}</h1>
            <p class="mt-2 text-body-sm text-ink-muted">Артикул: {{ $product->sku }}</p>
            <p class="text-body-sm text-ink-muted">Бренд: {{ $product->brand }}</p>

            <p class="mt-4 text-h2 font-bold">{{ number_format((float)$product->price, 2, ',', ' ') }} ₽</p>

            @if ($product->stock > 0)
                <p class="mt-2 text-success text-body-sm">В наличии: {{ $product->stock }} шт.</p>
                <form action="{{ route('cart.items.add') }}" method="POST" class="mt-6 flex items-center gap-3">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <label for="qty" class="sr-only">Количество</label>
                    <input id="qty" name="qty" type="number" min="1" max="{{ min(99, $product->stock) }}" value="1"
                           class="w-20 rounded-lg border border-ink/20 px-2 py-2 text-center">
                    <button type="submit" class="btn-primary">В корзину</button>
                </form>
            @else
                <p class="mt-2 text-danger font-semibold">Нет в наличии</p>
            @endif

            @if ($product->description)
                <div class="prose mt-6 max-w-none">{!! nl2br(e($product->description)) !!}</div>
            @endif

            @if ($product->attrs->isNotEmpty())
                <h2 class="text-h4 font-bold mt-8">Характеристики</h2>
                <dl class="mt-3 grid grid-cols-1 gap-2 text-body-sm">
                    @foreach ($product->attrs as $attr)
                        <div class="flex justify-between border-b border-ink/10 py-2">
                            <dt class="text-ink-muted">{{ $attr->name }}</dt>
                            <dd>{{ $attr->value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
    </div>

    {{-- Отзывы (Req 4.7) --}}
    <section aria-labelledby="reviews-heading" class="mt-14">
        <h2 id="reviews-heading" class="font-display">Отзывы</h2>
        <p class="mt-2 text-body-sm text-ink-muted">
            Всего: {{ $reviewsCount }} · Средняя оценка: {{ number_format($avgRating, 1, ',', ' ') }} / 5
        </p>

        @auth
            <a href="{{ route('reviews.create.product', ['productId' => $product->id]) }}" class="btn-outline mt-3 inline-block">
                Оставить отзыв
            </a>
        @else
            <p class="mt-3 text-body-sm">
                <a href="{{ route('auth.login.show') }}" class="text-accent">Войдите</a>, чтобы оставить отзыв.
            </p>
        @endauth

        @if ($reviews->isEmpty())
            <p class="mt-6 text-body-sm text-ink-muted">Пока нет одобренных отзывов о товаре.</p>
        @else
            <ul class="mt-6 space-y-4">
                @foreach ($reviews as $r)
                    <li class="rounded-2xl border border-ink/10 bg-canvas p-4">
                        <p class="text-body-sm font-semibold">{{ $r->user?->full_name ?? 'Покупатель' }}</p>
                        <p class="text-body-sm text-ink-muted">
                            Оценка: {{ $r->rating }}/5 · {{ optional($r->created_at)->format('d.m.Y') }}
                        </p>
                        <p class="mt-2 text-body-sm">{{ $r->text }}</p>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6">{{ $reviews->links() }}</div>
        @endif
    </section>
</section>

{{-- JSON-LD: schema.org/Product (Req 21.7) --}}
@include('seo._product_jsonld', ['product' => $product])
@endsection
