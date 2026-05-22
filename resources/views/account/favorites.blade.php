@extends('layouts.app')

@section('title', 'Избранное — Plumbing.Shop')
@section('meta_description', 'Избранные товары в личном кабинете Plumbing.Shop: быстрый доступ к понравившимся позициям и переход к покупке в один клик.')

@section('content')
<section class="container-page py-10 md:py-14">
    <h1 class="font-display uppercase">Избранное</h1>

    @if (session('status'))
        <div class="mt-4 rounded-2xl bg-green-50 text-green-900 px-4 py-3 text-body-sm">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mt-4 rounded-2xl bg-red-50 text-red-900 px-4 py-3 text-body-sm">{{ session('error') }}</div>
    @endif

    @if ($favorites->isEmpty())
        <p class="mt-6 text-body-sm text-ink-muted">Пока нет избранных товаров.</p>
    @else
        <ul class="mt-6 grid grid-cols-2 md:grid-cols-3 gap-4">
            @foreach ($favorites as $p)
                <li class="bg-canvas border border-ink/10 rounded-2xl p-4">
                    <a href="/product/{{ $p->slug }}">
                        <p class="font-semibold text-body-sm">{{ $p->name }}</p>
                        <p class="mt-2 font-bold">{{ number_format((float)$p->price, 2, ',', ' ') }} ₽</p>
                    </a>
                    <form action="{{ route('account.favorites.remove', $p->id) }}" method="POST" class="mt-3">
                        @csrf @method('DELETE')
                        <button class="text-body-sm text-ink-muted hover:text-danger">Удалить</button>
                    </form>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $favorites->links() }}</div>
    @endif
</section>
@endsection
