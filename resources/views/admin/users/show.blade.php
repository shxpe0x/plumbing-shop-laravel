@extends('admin.layout')

@section('title', 'Пользователь #'.$user->id)

@section('content')
@php
    $roleLabels = [
        'customer' => 'Покупатель',
        'content_manager' => 'Контент-менеджер',
        'administrator' => 'Администратор',
    ];
    $statusLabels = [
        'pending' => 'Ожидает подтверждения',
        'active' => 'Активен',
        'deactivated' => 'Заблокирован',
    ];
    $genderLabels = [
        'male' => 'Мужской',
        'female' => 'Женский',
        'other' => 'Другой',
        'not_specified' => 'Не указан',
    ];
@endphp

<a href="{{ route('admin.users.index') }}" class="text-body-sm text-ink-muted hover:text-accent">← К списку пользователей</a>

<h1 class="text-h3 font-bold mt-2">Пользователь #{{ $user->id }} — {{ $user->full_name }}</h1>

<div class="mt-6 grid lg:grid-cols-2 gap-6">
    <div class="bg-canvas rounded-2xl p-6">
        <h2 class="font-bold">Контакты и профиль</h2>
        <dl class="mt-4 space-y-2 text-body-sm">
            <div class="flex justify-between"><dt class="text-ink-muted">Email</dt><dd>{{ $user->email }}</dd></div>
            <div class="flex justify-between"><dt class="text-ink-muted">Телефон</dt><dd>{{ $user->phone ?: '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-ink-muted">Дата рождения</dt><dd>{{ $user->birthday ? $user->birthday->format('d.m.Y') : '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-ink-muted">Пол</dt><dd>{{ $genderLabels[$user->gender] ?? '—' }}</dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-muted shrink-0">Адрес</dt><dd class="text-right">{{ $user->address ?: '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-ink-muted">Город</dt><dd>{{ $user->city ?: '—' }}</dd></div>
        </dl>
    </div>

    <div class="bg-canvas rounded-2xl p-6">
        <h2 class="font-bold">Учётная запись</h2>
        <dl class="mt-4 space-y-2 text-body-sm">
            <div class="flex justify-between"><dt class="text-ink-muted">Роль</dt><dd>{{ $roleLabels[$user->role] ?? $user->role }}</dd></div>
            <div class="flex justify-between"><dt class="text-ink-muted">Статус</dt><dd>{{ $statusLabels[$user->status] ?? $user->status }}</dd></div>
            <div class="flex justify-between"><dt class="text-ink-muted">Email подтверждён</dt><dd>{{ $user->email_verified_at ? 'да' : 'нет' }}</dd></div>
            <div class="flex justify-between"><dt class="text-ink-muted">Подписка на новости</dt><dd>{{ $user->subscribed_to_news ? 'да' : 'нет' }}</dd></div>
            <div class="flex justify-between"><dt class="text-ink-muted">Дата регистрации</dt><dd>{{ optional($user->created_at)->format('d.m.Y H:i') }}</dd></div>
            <div class="flex justify-between"><dt class="text-ink-muted">Последний вход</dt><dd>{{ $user->last_login_at ? $user->last_login_at->format('d.m.Y H:i') : '—' }}</dd></div>
        </dl>

        <div class="mt-4 pt-4 border-t flex flex-wrap gap-2">
            <form action="{{ route('admin.users.role', $user->id) }}" method="POST" class="flex gap-1 items-center">
                @csrf
                <select name="role" class="input-pill">
                    <option value="customer"        @selected($user->role==='customer')>Покупатель</option>
                    <option value="content_manager" @selected($user->role==='content_manager')>Контент-менеджер</option>
                    <option value="administrator"   @selected($user->role==='administrator')>Администратор</option>
                </select>
                <button class="btn-outline">Сменить роль</button>
            </form>

            @if ($user->status === 'active')
                <form action="{{ route('admin.users.deactivate', $user->id) }}" method="POST">
                    @csrf <button class="text-danger hover:underline">Заблокировать</button>
                </form>
            @else
                <form action="{{ route('admin.users.activate', $user->id) }}" method="POST">
                    @csrf <button class="text-success hover:underline">Активировать</button>
                </form>
            @endif
        </div>
    </div>
</div>

<div class="mt-6 bg-canvas rounded-2xl p-6">
    <h2 class="font-bold">Заметка администратора</h2>
    <p class="text-caption text-ink-muted">Видна только администраторам.</p>
    <form action="{{ route('admin.users.note', $user->id) }}" method="POST" class="mt-3 space-y-3">
        @csrf
        <textarea name="notes" rows="6" class="input-pill" maxlength="5000"
                  placeholder="Например: VIP-клиент, индивидуальные условия доставки">{{ old('notes', $user->notes) }}</textarea>
        @error('notes')<p class="text-caption text-danger">{{ $message }}</p>@enderror
        <button class="btn-primary">Сохранить заметку</button>
    </form>
</div>
@endsection
