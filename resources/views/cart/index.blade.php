@extends('layouts.app')

{{-- SEO мета: пустые/частные значения, на странице корзины индексирование не требуется. --}}
@section('title', 'Корзина — Plumbing.Shop')
@section('meta_description', 'Корзина покупок интернет-магазина Plumbing.Shop: проверьте состав заказа, измените количество товаров и перейдите к оформлению.')

@section('content')
<section class="container-page py-10 md:py-14">
    <h1 class="font-display uppercase">Корзина</h1>

    {{-- Информационное уведомление: показывается, когда qty был ограничен сервером
         (например, превышен текущий остаток на складе). См. CartService::getLastNotice
         и Requirement 5.6. --}}
    @if (! empty($notice))
        <div role="status" aria-live="polite"
             class="mt-6 rounded-2xl border border-amber-300 bg-amber-50 px-5 py-3 text-body-sm text-amber-900"
             data-testid="cart-notice">
            {{ $notice }}
        </div>
    @endif

    @if ($items->isEmpty())
        {{-- Пустое состояние корзины (Requirement 5.5):
             сообщение «Корзина пуста» + кнопка перехода в каталог. --}}
        <div class="mt-10 rounded-3xl bg-canvas-soft px-6 sm:px-12 py-16 text-center"
             data-testid="cart-empty">
            <p class="text-h3 font-bold">Корзина пуста</p>
            <p class="mt-3 text-body text-ink-muted max-w-md mx-auto">
                Добавьте товары из каталога, чтобы оформить заказ.
            </p>
            <a href="/catalog" class="btn-primary mt-8 inline-block">Перейти в каталог</a>
        </div>
    @else
        <div class="mt-8 grid lg:grid-cols-[1fr_360px] gap-8 items-start">
            {{-- Список позиций (Requirement 5.1) --}}
            <ul class="divide-y divide-ink/10 rounded-2xl bg-canvas border border-ink/10"
                data-testid="cart-items">
                @foreach ($items as $item)
                    @php
                        $product   = $item->product;
                        $name      = $product?->name ?? 'Товар';
                        $unitPrice = $item->unit_price_snapshot;
                        $lineTotal = $item->lineTotal();
                        $img = $product?->images?->first();
                        $imgUrl = null;
                        if ($img) {
                            $path = $img->path ?? '';
                            $imgUrl = \Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])
                                ? $path
                                : asset('storage/'.$path);
                        }
                        $imgUrl = $imgUrl ?: asset('images/no-image.jpg');
                    @endphp
                    <li class="flex gap-4 p-4 sm:p-6"
                        data-testid="cart-item"
                        data-item-id="{{ $item->id }}">
                        <div class="w-20 h-20 sm:w-24 sm:h-24 shrink-0 rounded-xl overflow-hidden bg-canvas-soft border border-ink/10">
                            <img src="{{ $imgUrl }}"
                                 alt="{{ \Illuminate\Support\Str::limit($name, 125) }}"
                                 class="w-full h-full object-cover"
                                 loading="lazy"
                                 decoding="async">
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="text-body font-semibold truncate">{{ $name }}</p>
                            <p class="mt-1 text-body-sm text-ink-muted">
                                {{ number_format((float) $unitPrice, 2, ',', ' ') }} ₽ / шт.
                            </p>

                            <div class="mt-3 flex items-center gap-3 text-body-sm">
                                <label for="qty-{{ $item->id }}" class="sr-only">Количество</label>
                                <input id="qty-{{ $item->id }}"
                                       type="number"
                                       min="1"
                                       max="{{ \App\Modules\Cart\Services\CartService::MAX_QTY }}"
                                       value="{{ $item->qty }}"
                                       class="w-20 rounded-lg border border-ink/20 px-2 py-1 text-center"
                                       data-testid="cart-item-qty">
                                <button type="button"
                                        class="text-ink-muted hover:text-accent underline"
                                        data-testid="cart-item-remove">
                                    Удалить
                                </button>
                            </div>
                        </div>

                        <div class="text-right shrink-0">
                            <p class="text-body font-semibold whitespace-nowrap"
                               data-testid="cart-item-total">
                                {{ number_format((float) $lineTotal, 2, ',', ' ') }} ₽
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>

            {{-- Итог по корзине (Requirements 5.1, 5.2, 5.4) --}}
            <aside class="rounded-2xl bg-canvas-soft border border-ink/10 p-6 sticky top-4"
                   aria-label="Итог по корзине">
                <p class="text-body-sm text-ink-muted">Итого</p>
                <p class="mt-2 text-h2 font-bold" data-testid="cart-total">
                    {{ number_format((float) $total, 2, ',', ' ') }} ₽
                </p>
                <a href="/checkout" class="btn-primary mt-6 w-full text-center inline-block">
                    Оформить заказ
                </a>
                <a href="/catalog" class="mt-3 block text-center text-body-sm text-ink-muted hover:text-accent">
                    Продолжить покупки
                </a>
            </aside>
        </div>
    @endif
</section>
@endsection
