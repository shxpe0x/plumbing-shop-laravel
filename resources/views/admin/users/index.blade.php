@extends('admin.layout')

@section('title', 'Пользователи')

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
@endphp

<h1 class="text-h3 font-bold">Пользователи</h1>

<form method="GET" class="mt-4 flex gap-3 flex-wrap">
    <select name="role" class="input-pill">
        <option value="">Все роли</option>
        <option value="customer"        @selected(request('role')==='customer')>Покупатель</option>
        <option value="content_manager" @selected(request('role')==='content_manager')>Контент-менеджер</option>
        <option value="administrator"   @selected(request('role')==='administrator')>Администратор</option>
    </select>
    <select name="status" class="input-pill">
        <option value="">Все статусы</option>
        <option value="pending"     @selected(request('status')==='pending')>Ожидает подтверждения</option>
        <option value="active"      @selected(request('status')==='active')>Активен</option>
        <option value="deactivated" @selected(request('status')==='deactivated')>Заблокирован</option>
    </select>
    <button class="btn-outline">Применить фильтр</button>
</form>

<table class="w-full mt-6 text-body-sm bg-canvas rounded-2xl overflow-hidden">
    <thead class="text-left bg-canvas-soft">
        <tr>
            <th class="p-3">ID</th>
            <th class="p-3">ФИО</th>
            <th class="p-3">Email</th>
            <th class="p-3">Роль</th>
            <th class="p-3">Статус</th>
            <th class="p-3">Регистрация</th>
            <th class="p-3">Последний вход</th>
            <th class="p-3 text-right">Действия</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($users as $u)
            <tr class="border-t">
                <td class="p-3">{{ $u->id }}</td>
                <td class="p-3">
                    <a href="{{ route('admin.users.show', $u->id) }}" class="text-accent hover:underline">{{ $u->full_name }}</a>
                </td>
                <td class="p-3">{{ $u->email }}</td>
                <td class="p-3">{{ $roleLabels[$u->role] ?? $u->role }}</td>
                <td class="p-3">{{ $statusLabels[$u->status] ?? $u->status }}</td>
                <td class="p-3">{{ optional($u->created_at)->format('d.m.Y') }}</td>
                <td class="p-3">{{ $u->last_login_at ? $u->last_login_at->format('d.m.Y H:i') : '—' }}</td>
                <td class="p-3 text-right space-x-2 whitespace-nowrap">
                    <a href="{{ route('admin.users.show', $u->id) }}" class="text-accent hover:underline">Подробнее</a>
                    @if ($u->status === 'active')
                        <form action="{{ route('admin.users.deactivate', $u->id) }}" method="POST" class="inline">
                            @csrf <button class="text-danger hover:underline">Заблокировать</button>
                        </form>
                    @else
                        <form action="{{ route('admin.users.activate', $u->id) }}" method="POST" class="inline">
                            @csrf <button class="text-success hover:underline">Активировать</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="mt-6">{{ $users->links() }}</div>
@endsection
