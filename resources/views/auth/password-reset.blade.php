@extends('layouts.app')

@section('title', 'Сброс пароля — Plumbing.Shop')
@section('meta_description', 'Установите новый пароль для учётной записи Plumbing.Shop по ссылке восстановления, действующей 60 минут.')

@section('content')
<section class="container-page py-10 md:py-14 max-w-md">
    <h1 class="font-display uppercase">Новый пароль</h1>

    <form action="{{ route('auth.password.reset') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="password" class="block text-body-sm">Новый пароль</label>
            <input id="password" name="password" type="password" required minlength="8" maxlength="128"
                   class="input-pill mt-1">
            @error('password')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
            @error('token')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-body-sm">Подтверждение</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   class="input-pill mt-1">
        </div>
        <button type="submit" class="btn-primary w-full">Установить пароль</button>
    </form>
</section>
@endsection
