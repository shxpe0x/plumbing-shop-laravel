@extends('layouts.app')

@section('title', 'Обратный звонок — Plumbing.Shop')
@section('meta_description', 'Закажите обратный звонок Plumbing.Shop: специалист свяжется с вами в удобное время, ответит на вопросы и поможет с выбором товара.')

@section('content')
<section class="container-page py-10 md:py-14 max-w-md">
    <h1 class="font-display uppercase">Обратный звонок</h1>

    @if (session('feedback_status'))
        <div role="status" class="mt-4 rounded-2xl bg-green-50 text-green-900 px-4 py-3 text-body-sm">
            {{ session('feedback_status') }}
        </div>
    @endif

    <form action="{{ route('feedback.contact') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="kind" value="callback">
        <div>
            <label class="block text-body-sm">Имя</label>
            <input name="name" required minlength="2" maxlength="100"
                   value="{{ old('name') }}" class="input-pill mt-1">
            @error('name')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-body-sm">Телефон (+7XXXXXXXXXX или 8XXXXXXXXXX)</label>
            <input name="phone" required value="{{ old('phone') }}" class="input-pill mt-1"
                   type="tel" data-phone-mask placeholder="+7 (___) ___-__-__" maxlength="18" autocomplete="tel">
            @error('phone')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-body-sm">Удобное время</label>
            <select name="preferred_time" required class="input-pill mt-1">
                <option value="">Выберите интервал</option>
                <option>9:00–12:00</option>
                <option>12:00–15:00</option>
                <option>15:00–18:00</option>
                <option>18:00–21:00</option>
            </select>
            @error('preferred_time')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <button class="btn-primary w-full">Заказать звонок</button>
    </form>
</section>
@endsection
