@extends('layouts.app')

@section('title', 'Статья не найдена — Plumbing.Shop')
@section('meta_description', 'Запрашиваемая статья блога Plumbing.Shop не найдена. Вернитесь к списку статей и выберите интересующую тему.')

@section('content')
<section class="container-page py-16 text-center">
    <h1 class="font-display uppercase">Статья не найдена</h1>
    <p class="mt-3 text-body text-ink-muted">Возможно, она была удалена или ссылка устарела.</p>
    <a href="/blog" class="btn-primary mt-6 inline-block">Вернуться к списку</a>
</section>
@endsection
