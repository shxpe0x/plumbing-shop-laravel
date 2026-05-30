@extends('layouts.app')

@section('title', $post->title.' — Plumbing.Shop')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($post->body), 155))

@section('content')
@php
    // Санитайзер на чтении — последний рубеж против stored XSS (Req 17/20.3).
    $sanitizer = app(\App\Modules\Content\Services\HtmlSanitizer::class);
    $renderedBody = $sanitizer->clean($post->body);
@endphp
<section class="container-page py-10 md:py-14 max-w-3xl">
    <p class="text-body-sm text-ink-muted">{{ optional($post->published_at)->format('d.m.Y') }}</p>
    <h1 class="font-display uppercase mt-2">{{ $post->title }}</h1>
    <p class="mt-2 text-body-sm text-ink-muted">Автор: {{ $post->author?->full_name ?? '—' }}</p>

    <article class="prose mt-6 max-w-none">{!! $renderedBody !!}</article>

    @if ($relatedProducts->isNotEmpty())
        <h2 class="text-h4 font-bold mt-10">Связанные товары</h2>
        <ul class="mt-4 grid grid-cols-2 md:grid-cols-3 gap-4">
            @foreach ($relatedProducts as $p)
                <li class="bg-canvas border border-ink/10 rounded-2xl p-4">
                    <a href="/product/{{ $p->slug }}" class="block">
                        <p class="font-semibold text-body-sm">{{ $p->name }}</p>
                        <p class="mt-2 font-bold">{{ number_format((float)$p->price, 2, ',', ' ') }} ₽</p>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endsection
