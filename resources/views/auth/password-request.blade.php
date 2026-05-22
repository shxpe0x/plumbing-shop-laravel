@extends('layouts.app')

@section('title', 'Восстановление пароля — Plumbing.Shop')
@section('meta_description', 'Восстановление пароля учётной записи Plumbing.Shop: укажите email, на который мы отправим ссылку для сброса пароля.')

@section('content')
<section class="container-page py-10 md:py-14 max-w-md">
    <h1 class="font-display uppercase">Восстановление пароля</h1>
    <p class="mt-3 text-body-sm text-ink-muted">Укажите email — мы отправим ссылку для сброса (действует 60 минут).</p>

    <form action="{{ route('auth.password.request') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-body-sm">Email</label>
            <input id="email" name="email" type="email" required maxlength="254"
                   value="{{ old('email') }}" class="input-pill mt-1">
            @error('email')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn-primary w-full">Отправить ссылку</button>
    </form>
</section>
@endsection
