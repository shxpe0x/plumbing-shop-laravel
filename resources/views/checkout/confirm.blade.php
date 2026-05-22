@extends('layouts.app')

@section('title', 'Заказ оформлен — Plumbing.Shop')
@section('meta_description', 'Заказ успешно оформлен. На указанный email отправлено подтверждение с номером заказа и составом покупки в Plumbing.Shop.')

@section('content')
<section class="container-page py-16 text-center">
    <h1 class="font-display uppercase">Заказ оформлен</h1>
    <p class="mt-3 text-body">Номер заказа: <strong>{{ $order->number }}</strong></p>
    <p class="mt-2 text-body-sm text-ink-muted">Сумма: {{ number_format((float)$order->total, 2, ',', ' ') }} ₽</p>
    <p class="mt-2 text-body-sm text-ink-muted">Подтверждение отправлено на {{ $order->email }}.</p>

    <div class="mt-8 flex gap-3 justify-center">
        <a href="/catalog" class="btn-outline">Продолжить покупки</a>
        @auth<a href="{{ route('account.orders') }}" class="btn-primary">Мои заказы</a>@endauth
    </div>
</section>
@endsection
