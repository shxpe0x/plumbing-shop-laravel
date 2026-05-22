@extends('layouts.app')

@section('title', 'Поиск — Plumbing.Shop')
@section('meta_description', 'Поиск по каталогу Plumbing.Shop: найдите смеситель, раковину, унитаз или душевую систему по названию, артикулу или бренду.')

@section('content')
<section class="container-page py-8 md:py-12">
    <h1 class="font-display uppercase">Поиск</h1>

    <form method="GET" action="/search" class="mt-4 max-w-xl">
        <label for="q" class="sr-only">Поисковый запрос</label>
        <input id="q" name="q" type="search" minlength="1" maxlength="100"
               value="{{ $q }}" class="input-pill" placeholder="Что ищем?">
    </form>

    @if ($products === null)
        <p class="mt-6 text-body-sm text-ink-muted">Введите запрос длиной от 2 до 100 символов.</p>
    @elseif ($products->total() === 0)
        <div class="mt-8 rounded-2xl bg-canvas-soft px-6 py-12 text-center">
            <p class="text-body">По запросу ничего не найдено</p>
            <a href="/catalog" class="btn-outline mt-4 inline-block">Перейти в каталог</a>
        </div>
    @else
        <p class="mt-4 text-body-sm text-ink-muted">Найдено: {{ $products->total() }}</p>
        <ul class="mt-6 grid grid-cols-2 md:grid-cols-3 gap-4">
            @foreach ($products as $p)
                <li class="bg-canvas border border-ink/10 rounded-2xl p-4">
                    <a href="/product/{{ $p->slug }}" class="block">
                        <p class="font-semibold">{{ $p->name }}</p>
                        <p class="text-body-sm text-ink-muted">{{ $p->brand }} · {{ $p->sku }}</p>
                        <p class="mt-2 text-h4 font-bold">{{ number_format((float)$p->price, 2, ',', ' ') }} ₽</p>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-8">{{ $products->links() }}</div>
    @endif
</section>
@endsection
