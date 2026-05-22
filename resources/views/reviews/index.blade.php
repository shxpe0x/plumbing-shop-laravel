@extends('layouts.app')

@section('title', 'Отзывы — Plumbing.Shop')
@section('meta_description', 'Отзывы покупателей о магазине Plumbing.Shop: реальные мнения о товарах, сервисе и качестве доставки.')

@section('content')
<section class="container-page py-10 md:py-14">
    <h1 class="font-display uppercase">Отзывы о магазине</h1>

    @if (session('status'))
        <div class="mt-4 rounded-2xl bg-green-50 text-green-900 px-4 py-3 text-body-sm">{{ session('status') }}</div>
    @endif

    @auth
        <a href="{{ route('reviews.create.shop') }}" class="btn-outline mt-3 inline-block">Оставить отзыв</a>
    @else
        <p class="mt-3 text-body-sm">
            <a href="{{ route('auth.login.show') }}" class="text-accent">Войдите</a>, чтобы оставить отзыв.
        </p>
    @endauth

    @if ($reviews->isEmpty())
        <p class="mt-6 text-body-sm text-ink-muted">Пока нет одобренных отзывов.</p>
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
@endsection
