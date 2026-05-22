@extends('layouts.app')

@section('title', 'Вход — Plumbing.Shop')
@section('meta_description', 'Войдите в личный кабинет Plumbing.Shop, чтобы оформлять заказы, отслеживать доставку и управлять подпиской на акции.')

@section('content')
<section class="container-page py-10 md:py-14 max-w-md">
    <h1 class="font-display uppercase">Вход</h1>

    @if (session('status'))
        <div class="mt-4 rounded-2xl bg-canvas-soft px-4 py-3 text-body-sm">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mt-4 rounded-2xl bg-red-50 text-red-900 px-4 py-3 text-body-sm">{{ session('error') }}</div>
    @endif

    <form action="{{ route('auth.login') }}" method="POST" class="mt-6 space-y-4" novalidate>
        @csrf
        <div>
            <label for="email" class="block text-body-sm">Email</label>
            <input id="email" name="email" type="email" required maxlength="254"
                   value="{{ old('email') }}" class="input-pill mt-1" autocomplete="email">
            @error('email')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="block text-body-sm">Пароль</label>
            <input id="password" name="password" type="password" required maxlength="128"
                   class="input-pill mt-1" autocomplete="current-password">
            @error('password')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn-primary w-full">Войти</button>
    </form>

    <p class="mt-4 text-body-sm">
        Нет аккаунта? <a href="{{ route('auth.register.show') }}" class="text-accent">Зарегистрироваться</a>
    </p>
    <p class="mt-2 text-body-sm">
        <a href="{{ route('auth.password.request.show') }}" class="text-ink-muted hover:text-accent">Забыли пароль?</a>
    </p>
</section>
@endsection
