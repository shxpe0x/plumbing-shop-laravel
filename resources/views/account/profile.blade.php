@extends('layouts.app')

@section('title', 'Профиль — Plumbing.Shop')
@section('meta_description', 'Профиль учётной записи Plumbing.Shop: ФИО, контакты, адрес доставки и подписка на новости и акции магазина.')

@section('content')
<section class="container-page py-10 md:py-14 max-w-2xl">
    <h1 class="font-display uppercase">Профиль</h1>

    @if (session('status'))
        <div class="mt-4 rounded-2xl bg-green-50 text-green-900 px-4 py-3 text-body-sm">{{ session('status') }}</div>
    @endif

    <form action="{{ route('account.profile.update') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <div>
            <label class="block text-body-sm">ФИО</label>
            <input name="full_name" required maxlength="100"
                   value="{{ old('full_name', $user->full_name) }}" class="input-pill mt-1">
            @error('full_name')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-body-sm">Телефон (+7XXXXXXXXXX)</label>
            <input name="phone" required value="{{ old('phone', $user->phone) }}" class="input-pill mt-1"
                   type="tel" data-phone-mask placeholder="+7 (___) ___-__-__" maxlength="18" autocomplete="tel">
            @error('phone')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-body-sm">Email</label>
            <input name="email" type="email" required maxlength="254"
                   value="{{ old('email', $user->email) }}" class="input-pill mt-1">
            @error('email')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-body-sm">Дата рождения</label>
                <input name="birthday" type="date"
                       value="{{ old('birthday', optional($user->birthday)->format('Y-m-d')) }}" class="input-pill mt-1">
                @error('birthday')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-body-sm">Пол</label>
                <select name="gender" class="input-pill mt-1">
                    <option value="">— не указан —</option>
                    <option value="male"   @selected(old('gender', $user->gender) === 'male')>Мужской</option>
                    <option value="female" @selected(old('gender', $user->gender) === 'female')>Женский</option>
                    <option value="other"  @selected(old('gender', $user->gender) === 'other')>Другой</option>
                </select>
                @error('gender')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label class="block text-body-sm">Город</label>
            <input name="city" maxlength="100"
                   value="{{ old('city', $user->city) }}" class="input-pill mt-1">
            @error('city')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-body-sm">Адрес доставки</label>
            <textarea name="address" rows="3" required minlength="10" maxlength="500"
                      class="input-pill mt-1">{{ old('address', $user->address) }}</textarea>
            @error('address')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <label class="block text-body-sm">
            <input type="checkbox" name="subscribed_to_news" value="1" @checked($user->subscribed_to_news)>
            Подписка на новости и акции
        </label>

        @if ($user->created_at || $user->last_login_at)
            <div class="text-caption text-ink-muted pt-2 border-t border-ink/10">
                @if ($user->created_at)Дата регистрации: {{ $user->created_at->format('d.m.Y') }}.@endif
                @if ($user->last_login_at) Последний вход: {{ $user->last_login_at->format('d.m.Y H:i') }}.@endif
            </div>
        @endif

        <button class="btn-primary">Сохранить</button>
    </form>
</section>
@endsection
