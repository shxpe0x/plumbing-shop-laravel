@extends('layouts.app')

@section('title', $title.' — Plumbing.Shop')
@section('meta_description', $page?->meta_description ?? \Illuminate\Support\Str::limit(strip_tags($defaultBody), 155))

@section('content')
<section class="container-page py-10 md:py-14">
    <h1 class="font-display uppercase">{{ $title }}</h1>
    <article class="prose mt-6 max-w-3xl">
        {!! $page?->body ?: $defaultBody !!}
    </article>
</section>
@endsection
