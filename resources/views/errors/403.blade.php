{{-- Страница «Доступ запрещён» (HTTP 403).
     Соответствие Requirement 18.5: пользователь без необходимой роли
     получает отдельную страницу-заглушку, которая НЕ раскрывает структуру
     Admin_Panel (никаких меню/ссылок на разделы админки, никаких намёков
     на запрашиваемый ресурс — только нейтральное сообщение и переход на
     главную). --}}
@extends('layouts.app')

@section('title', 'Доступ запрещён — Plumbing_Shop')
@section('meta_description', 'Доступ к запрашиваемой странице ограничен. Вернитесь на главную страницу Plumbing_Shop.')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-16 text-center">
        <p class="text-sm font-medium uppercase tracking-wide text-gray-500">
            Ошибка 403
        </p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">
            Доступ запрещён
        </h1>
        <p class="mt-4 text-base text-gray-600">
            У вас нет прав для просмотра этой страницы.
        </p>
        <div class="mt-8">
            <a href="{{ url('/') }}"
               class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                Вернуться на главную
            </a>
        </div>
    </section>
@endsection
