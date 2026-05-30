@extends('layouts.app')

@section('title', $title.' — Plumbing.Shop')
@section('meta_description', $page?->meta_description ?? \Illuminate\Support\Str::limit(strip_tags($defaultBody), 155))

@section('content')
{{-- Санитизация HTML на чтении (страховка против записей, попавших в БД до
     включения серверной санитизации в AdminContentController). См. Req 17/20.3. --}}
@php
    $sanitizer = app(\App\Modules\Content\Services\HtmlSanitizer::class);
    $renderedBody = $sanitizer->clean($page?->body ?: $defaultBody);
@endphp
<section class="container-page py-10 md:py-14">
    <h1 class="font-display uppercase">{{ $title }}</h1>
    <article class="prose mt-6 max-w-3xl">
        {!! $renderedBody !!}
    </article>
</section>
@endsection
