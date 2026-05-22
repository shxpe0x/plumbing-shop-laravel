@extends('admin.layout')

@section('title', 'Настройки магазина')

@section('content')
<h1 class="text-h3 font-bold">Настройки магазина</h1>

<form action="{{ route('admin.settings.update') }}" method="POST" class="mt-6 space-y-4 max-w-2xl">
    @csrf @method('PUT')

    <div>
        <label class="block text-body-sm">Контактные телефоны (по одному на строку)</label>
        @php $phones = $settings->contact_phones ?? []; @endphp
        @for ($i = 0; $i < 5; $i++)
            <input name="contact_phones[]" value="{{ $phones[$i] ?? '' }}" class="input-pill mt-1" placeholder="+7XXXXXXXXXX">
        @endfor
        @error('contact_phones')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-body-sm">Контактные Email (по одному на строку)</label>
        @php $emails = $settings->contact_emails ?? []; @endphp
        @for ($i = 0; $i < 3; $i++)
            <input name="contact_emails[]" value="{{ $emails[$i] ?? '' }}" class="input-pill mt-1">
        @endfor
        @error('contact_emails')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-body-sm">Физический адрес</label>
        <input name="address" value="{{ $settings->address }}" class="input-pill mt-1">
        @error('address')<p class="mt-1 text-caption text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="block text-body-sm">Режим работы</label>
        <textarea name="working_hours" rows="3" class="input-pill mt-1">{{ $settings->working_hours }}</textarea>
    </div>

    <label class="block text-body-sm">
        <input type="checkbox" name="chat_enabled" value="1" @checked($settings->chat_enabled)>
        Включить онлайн-чат на сайте
    </label>
    <label class="block text-body-sm">
        <input type="checkbox" name="sms_enabled" value="1" @checked($settings->sms_enabled)>
        Включить SMS-уведомления о заказах
    </label>

    <button class="btn-primary">Сохранить настройки</button>
</form>
@endsection
