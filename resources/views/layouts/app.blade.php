{{-- Базовый Storefront-лэйаут.
     - Один <main> и один <h1> на странице (Req 21.3 — SEO семантика).
     - Семантические секции header/nav/main/footer.
     - alt-атрибуты задаются в шаблонах вызывающих сторон (Req 21.8).
--}}
<!DOCTYPE html>
<html lang="ru" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- SEO: Title 30..60, Description 70..160 (Req 21.1) --}}
    <title>@yield('title', 'Plumbing_Shop — интернет-магазин сантехники')</title>
    <meta name="description" content="@yield('meta_description', 'Plumbing_Shop — каталог смесителей, раковин, унитазов и душевых систем. Доставка по России, гарантия от производителя, оплата онлайн или при получении.')">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @include('partials.nav')

    <main id="main" class="min-h-screen">
        @yield('content')
    </main>

    @include('partials.footer')

    {{-- Плавающая кнопка обратного звонка (Req 10.1) --}}
    <a href="{{ route('feedback.callback') }}"
       class="fixed bottom-6 left-6 z-40 bg-accent text-canvas rounded-pill px-4 py-3 shadow-card hover:bg-accent-dark transition"
       data-testid="callback-button">
        Консультация
    </a>

    @include('partials.chat-widget')
</body>
</html>
