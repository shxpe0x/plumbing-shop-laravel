@extends('layouts.app')

@section('title', 'Блог — Plumbing.Shop')
@section('meta_description', 'Блог Plumbing.Shop: статьи о выборе, установке и уходе за сантехникой, ремонте и сравнении товаров. Полезные материалы для покупателей.')

@section('content')
<section class="container-page py-10 md:py-14">
    <h1 class="font-display uppercase">Блог</h1>

    @if ($posts->isEmpty())
        <p class="mt-6 text-body-sm text-ink-muted">Пока нет опубликованных статей.</p>
    @else
        <ul class="mt-8 grid md:grid-cols-2 gap-6">
            @foreach ($posts as $p)
                <li class="bg-canvas border border-ink/10 rounded-2xl p-6">
                    <p class="text-body-sm text-ink-muted">{{ optional($p->published_at)->format('d.m.Y') }}</p>
                    <h2 class="mt-2 text-h4 font-bold">
                        <a href="/blog/{{ $p->slug }}" class="hover:text-accent">{{ $p->title }}</a>
                    </h2>
                </li>
            @endforeach
        </ul>
        <div class="mt-8">{{ $posts->links() }}</div>
    @endif
</section>
@endsection
