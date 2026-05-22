@extends('layouts.app')

@section('title', 'Личный кабинет — Plumbing.Shop')
@section('meta_description', 'Личный кабинет Plumbing.Shop: ваши заказы, избранные товары, профиль и подписка на новости и акции магазина.')

@section('content')
<section class="container-page py-10 md:py-14">
    <h1 class="font-display uppercase">Личный кабинет</h1>
    <p class="mt-2 text-body-sm text-ink-muted">{{ $user->full_name }} · {{ $user->email }}</p>

    @if (session('status'))
        <div class="mt-4 rounded-2xl bg-canvas-soft px-4 py-3 text-body-sm">{{ session('status') }}</div>
    @endif

    <ul class="mt-6 grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <li><a href="{{ route('account.orders') }}" class="block bg-canvas-soft rounded-2xl p-6 hover:shadow-card">Мои заказы</a></li>
        <li><a href="{{ route('account.favorites') }}" class="block bg-canvas-soft rounded-2xl p-6 hover:shadow-card">Избранное</a></li>
        <li><a href="{{ route('account.profile') }}" class="block bg-canvas-soft rounded-2xl p-6 hover:shadow-card">Профиль</a></li>
        <li>
            <form action="{{ route('auth.logout') }}" method="POST">@csrf
                <button class="block w-full text-left bg-canvas-soft rounded-2xl p-6 hover:shadow-card">Выйти</button>
            </form>
        </li>
    </ul>
</section>
@endsection
