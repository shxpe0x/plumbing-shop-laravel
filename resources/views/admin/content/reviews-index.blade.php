@extends('admin.layout')

@section('title', 'Модерация отзывов')

@section('content')
@php
    $kindLabels = ['product' => 'О товаре', 'shop' => 'О магазине'];
@endphp

<h1 class="text-h3 font-bold">Модерация отзывов</h1>

<form method="GET" class="mt-4">
    <select name="status" class="input-pill" onchange="this.form.submit()">
        <option value="pending"  @selected(request('status','pending')==='pending')>На модерации</option>
        <option value="approved" @selected(request('status')==='approved')>Одобренные</option>
        <option value="rejected" @selected(request('status')==='rejected')>Отклонённые</option>
        <option value="deleted"  @selected(request('status')==='deleted')>Удалённые</option>
    </select>
</form>

<ul class="mt-6 space-y-4">
    @foreach ($reviews as $r)
        <li class="bg-canvas rounded-2xl p-4">
            <p class="text-body-sm text-ink-muted">
                {{ $kindLabels[$r->kind] ?? $r->kind }} · {{ optional($r->created_at)->format('d.m.Y') }} · {{ $r->user?->full_name }}
            </p>
            <p class="text-body-sm">Оценка: {{ $r->rating }}/5</p>
            <p class="mt-2 text-body-sm">{{ $r->text }}</p>
            @if ($r->rejection_reason)
                <p class="mt-1 text-body-sm text-danger">Причина отклонения: {{ $r->rejection_reason }}</p>
            @endif
            <div class="mt-3 flex flex-wrap gap-2">
                <form action="{{ route('admin.reviews.approve', $r->id) }}" method="POST">@csrf
                    <button class="text-success hover:underline">Одобрить</button>
                </form>
                <form action="{{ route('admin.reviews.reject', $r->id) }}" method="POST" class="flex gap-2">
                    @csrf
                    <input name="rejection_reason" placeholder="Причина (от 5 до 500 символов)" minlength="5" maxlength="500" class="input-pill">
                    <button class="text-danger hover:underline">Отклонить</button>
                </form>
                <form action="{{ route('admin.reviews.delete', $r->id) }}" method="POST">@csrf @method('DELETE')
                    <button class="text-ink-muted hover:underline">Удалить</button>
                </form>
            </div>
        </li>
    @endforeach
</ul>

@if ($reviews->isEmpty())
    <p class="mt-6 text-body-sm text-ink-muted">Отзывов в выбранном статусе пока нет.</p>
@endif

<div class="mt-6">{{ $reviews->links() }}</div>
@endsection
