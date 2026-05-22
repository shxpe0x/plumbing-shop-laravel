@extends('layouts.app')

@section('title', 'Регистрация — Plumbing.Shop')
@section('meta_description', 'Создайте учётную запись Plumbing.Shop, чтобы быстрее оформлять заказы, отслеживать доставку и копить отзывы о товарах.')

@section('content')
<section class="container-page py-10 md:py-14 max-w-md">
    <h1 class="font-display uppercase">Регистрация</h1>

    <form action="{{ route('auth.register') }}" method="POST" class="mt-6 space-y-4" novalidate>
        @csrf
        <div>
            <label for="full_name" class="block text-body-sm">ФИО</label>
            <input id="full_name" name="full_name" required minlength="2" maxlength="150"
                   value="{{ old('full_name') }}" class="input-pill mt-1">
            @error('full_name')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="block text-body-sm">Email</label>
            <input id="email" name="email" type="email" required minlength="5" maxlength="254"
                   value="{{ old('email') }}" class="input-pill mt-1" autocomplete="email">
            @error('email')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="phone" class="block text-body-sm">Телефон</label>
            <input id="phone" name="phone" type="tel" required
                   value="{{ old('phone') }}" class="input-pill mt-1"
                   placeholder="+7 (___) ___-__-__"
                   data-phone-mask
                   maxlength="18"
                   autocomplete="tel">
            <p class="text-caption text-ink-muted mt-1">Формат: +7 (XXX) XXX-XX-XX</p>
            @error('phone')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="block text-body-sm">Пароль (8–128 символов, ≥1 буква + ≥1 цифра)</label>
            <input id="password" name="password" type="password" required minlength="8" maxlength="128"
                   class="input-pill mt-1" autocomplete="new-password">
            @error('password')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-body-sm">Подтверждение пароля</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   class="input-pill mt-1" autocomplete="new-password">
        </div>

        <button type="submit" class="btn-primary w-full">Зарегистрироваться</button>
    </form>

    <p class="mt-4 text-body-sm">
        Уже есть аккаунт? <a href="{{ route('auth.login.show') }}" class="text-accent">Войти</a>
    </p>
</section>
@endsection
