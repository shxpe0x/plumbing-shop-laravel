@extends('layouts.app')

@section('title', 'Оставить отзыв — Plumbing.Shop')
@section('meta_description', 'Оставьте отзыв в Plumbing.Shop: помогите другим покупателям сделать выбор, поделитесь опытом покупки или использования товара.')

@section('content')
<section class="container-page py-10 md:py-14 max-w-2xl">
    <h1 class="font-display uppercase">Ваш отзыв</h1>

    <form action="{{ route('reviews.store') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="kind" value="{{ $kind }}">
        @if ($productId)
            <input type="hidden" name="product_id" value="{{ $productId }}">
        @endif

        <div>
            <label class="block text-body-sm">Оценка (1–5)</label>
            <input name="rating" type="number" min="1" max="5" required
                   value="{{ old('rating', 5) }}" class="input-pill mt-1 w-24">
            @error('rating')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-body-sm">Текст отзыва (10–2000 символов)</label>
            <textarea name="text" rows="6" required minlength="10" maxlength="2000"
                      class="input-pill mt-1">{{ old('text') }}</textarea>
            @error('text')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
        </div>
        <button class="btn-primary">Отправить</button>
    </form>
</section>
@endsection
