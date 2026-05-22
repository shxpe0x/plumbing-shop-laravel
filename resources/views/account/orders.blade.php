@extends('layouts.app')

@section('title', 'Мои заказы — Plumbing.Shop')
@section('meta_description', 'История заказов в личном кабинете Plumbing.Shop: статусы, суммы и возможность отмены заказов в обработке.')

@section('content')
<section class="container-page py-10 md:py-14">
    <h1 class="font-display uppercase">Мои заказы</h1>

    @if (session('status'))
        <div class="mt-4 rounded-2xl bg-green-50 text-green-900 px-4 py-3 text-body-sm">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mt-4 rounded-2xl bg-red-50 text-red-900 px-4 py-3 text-body-sm">{{ session('error') }}</div>
    @endif

    @if ($orders->isEmpty())
        <p class="mt-6 text-body-sm text-ink-muted">У вас пока нет заказов. <a href="/catalog" class="text-accent">Перейти в каталог</a>.</p>
    @else
        <table class="w-full mt-6 text-body-sm">
            <thead class="text-left text-ink-muted">
                <tr>
                    <th class="py-2">№</th>
                    <th class="py-2">Дата</th>
                    <th class="py-2">Сумма</th>
                    <th class="py-2">Статус</th>
                    <th class="py-2"></th>
                </tr>
            </thead>
            <tbody>
            @foreach ($orders as $o)
                <tr class="border-t border-ink/10">
                    <td class="py-3">{{ $o->number }}</td>
                    <td class="py-3">{{ optional($o->placed_at)->format('d.m.Y') }}</td>
                    <td class="py-3">{{ number_format((float)$o->total, 2, ',', ' ') }} ₽</td>
                    <td class="py-3">
                        @php
                            $statuses = [
                                'new'        => 'оформлен',
                                'processing' => 'в обработке',
                                'shipped'    => 'отправлен',
                                'delivered'  => 'доставлен',
                                'completed'  => 'выполнен',
                                'cancelled'  => 'отменён',
                            ];
                        @endphp
                        {{ $statuses[$o->status] ?? $o->status }}
                    </td>
                    <td class="py-3 text-right">
                        @if (in_array($o->status, ['new','processing'], true))
                            <form action="{{ route('account.orders.cancel', $o->id) }}" method="POST">
                                @csrf
                                <button class="text-danger hover:underline">Отменить</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</section>
@endsection
