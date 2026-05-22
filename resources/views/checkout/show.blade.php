@extends('layouts.app')

@section('title', 'Оформление заказа — Plumbing.Shop')
@section('meta_description', 'Оформление заказа в Plumbing.Shop: укажите контактные данные, адрес доставки и способ оплаты, чтобы завершить покупку.')

@section('content')
<section class="container-page py-10 md:py-14">
    <h1 class="font-display uppercase">Оформление заказа</h1>

    @if ($items->isEmpty())
        <p class="mt-6 text-body">Корзина пуста. <a href="/catalog" class="text-accent">Перейти в каталог</a>.</p>
    @else
        @if ($errors->has('cart'))
            <div class="mt-4 rounded-2xl bg-red-50 text-red-900 px-4 py-3 text-body-sm">{{ $errors->first('cart') }}</div>
        @endif
        @if ($errors->has('general'))
            <div class="mt-4 rounded-2xl bg-red-50 text-red-900 px-4 py-3 text-body-sm">{{ $errors->first('general') }}</div>
        @endif

        <div class="grid lg:grid-cols-[1fr_360px] gap-8 mt-6">
            <form action="{{ route('checkout.place') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-body-sm">ФИО</label>
                    <input name="full_name" required minlength="2" maxlength="150"
                           value="{{ old('full_name', auth()->user()?->full_name) }}" class="input-pill mt-1">
                    @error('full_name')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-body-sm">Телефон</label>
                    <input name="phone" required pattern="^\+?\d{10,15}$"
                           type="tel" data-phone-mask placeholder="+7 (___) ___-__-__" maxlength="18" autocomplete="tel"
                           value="{{ old('phone', auth()->user()?->phone) }}" class="input-pill mt-1">
                    @error('phone')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-body-sm">Email</label>
                    <input name="email" type="email" required maxlength="254"
                           value="{{ old('email', auth()->user()?->email) }}" class="input-pill mt-1">
                    @error('email')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-body-sm">Адрес доставки</label>
                    <textarea name="address" required minlength="5" maxlength="500" rows="3"
                              class="input-pill mt-1">{{ old('address', auth()->user()?->address) }}</textarea>
                    @error('address')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-body-sm">Способ оплаты</label>
                    @php
                        $methods = $settings->payment_methods ?? [];
                        $online = collect($methods)->first(fn($m) => $m['name'] === 'Онлайн') ?? ['enabled'=>true];
                        $cod    = collect($methods)->first(fn($m) => $m['name'] === 'При получении') ?? ['enabled'=>true];
                    @endphp
                    @if ($online['enabled'] ?? true)
                        <label class="block text-body-sm mt-1">
                            <input type="radio" name="payment_method" value="online"
                                   @checked(old('payment_method', 'online') === 'online')> Онлайн-оплата
                        </label>
                    @endif
                    @if ($cod['enabled'] ?? true)
                        <label class="block text-body-sm">
                            <input type="radio" name="payment_method" value="on_delivery"
                                   @checked(old('payment_method') === 'on_delivery')> При получении
                        </label>
                    @endif
                    @error('payment_method')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-body-sm">Комментарий</label>
                    <textarea name="comment" maxlength="1000" rows="3" class="input-pill mt-1">{{ old('comment') }}</textarea>
                    @error('comment')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
                </div>
                <button class="btn-primary">Оформить заказ</button>
            </form>

            <aside class="bg-canvas-soft rounded-2xl p-6 sticky top-4">
                <h2 class="font-bold">Состав заказа</h2>
                <ul class="mt-3 space-y-2 text-body-sm">
                    @foreach ($items as $i)
                        <li class="flex justify-between gap-3">
                            <span class="truncate">{{ $i->product?->name }} × {{ $i->qty }}</span>
                            <span class="whitespace-nowrap">{{ number_format((float)$i->lineTotal(), 2, ',', ' ') }} ₽</span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-4 text-h4 font-bold">Итого: {{ number_format((float)$total, 2, ',', ' ') }} ₽</p>
            </aside>
        </div>
    @endif
</section>
@endsection
