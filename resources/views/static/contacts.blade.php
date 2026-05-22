@extends('layouts.app')

@section('title', 'Контакты — Plumbing.Shop')
@section('meta_description', 'Контактная информация Plumbing.Shop: телефоны, email, адрес офиса, режим работы и форма для обращения.')

@section('content')
<section class="container-page py-10 md:py-14">
    <h1 class="font-display uppercase">Контакты</h1>

    <div class="grid md:grid-cols-2 gap-8 mt-6">
        <div class="space-y-2">
            <p class="font-semibold">Телефоны</p>
            <ul class="text-body-sm space-y-1">
                @foreach ($settings->contact_phones ?? [] as $phone)
                    <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="hover:text-accent">{{ $phone }}</a></li>
                @endforeach
            </ul>

            <p class="mt-4 font-semibold">Email</p>
            <ul class="text-body-sm space-y-1">
                @foreach ($settings->contact_emails ?? [] as $email)
                    <li><a href="mailto:{{ $email }}" class="hover:text-accent">{{ $email }}</a></li>
                @endforeach
            </ul>

            <p class="mt-4 font-semibold">Адрес</p>
            <p class="text-body-sm">{{ $settings->address }}</p>

            <p class="mt-4 font-semibold">Режим работы</p>
            <p class="text-body-sm whitespace-pre-line">{{ $settings->working_hours }}</p>

            {{-- Карта-заглушка (можно подключить Yandex Maps API при необходимости) --}}
            <div class="mt-6 aspect-video rounded-2xl bg-canvas-soft grid place-items-center text-ink-muted">
                <span class="text-body-sm">Карта офиса</span>
            </div>
        </div>

        {{-- Контактная форма (Req 11.4) --}}
        <form action="{{ route('feedback.contact') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="kind" value="contact_compact">
            @if (session('feedback_status'))
                <div role="status" class="rounded-2xl bg-green-50 text-green-900 px-4 py-3 text-body-sm">
                    {{ session('feedback_status') }}
                </div>
            @endif

            <div>
                <label for="name" class="block text-body-sm">Имя</label>
                <input id="name" name="name" required minlength="2" maxlength="50"
                       value="{{ old('name') }}" class="input-pill mt-1">
                @error('name')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="email" class="block text-body-sm">Email</label>
                <input id="email" name="email" type="email" required maxlength="254"
                       value="{{ old('email') }}" class="input-pill mt-1">
                @error('email')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="message" class="block text-body-sm">Сообщение</label>
                <textarea id="message" name="message" required minlength="10" maxlength="1000" rows="5"
                          class="input-pill mt-1">{{ old('message') }}</textarea>
                @error('message')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-primary">Отправить</button>
        </form>
    </div>
</section>
@endsection
