<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Админ-панель') — Plumbing.Shop</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas-soft">
<header class="bg-ink text-canvas">
    {{-- Верхняя строка: лого + кнопки «На сайт» / «Выйти» (всегда видны) --}}
    <div class="container-page py-3 flex items-center gap-4">
        <a href="{{ route('admin.dashboard') }}" class="font-bold whitespace-nowrap">Админ-панель</a>
        <div class="ml-auto flex items-center gap-3">
            <a href="{{ url('/') }}" class="text-body-sm hover:text-accent whitespace-nowrap">На сайт</a>
            <form action="{{ route('auth.logout') }}" method="POST">@csrf
                <button class="text-body-sm hover:text-accent whitespace-nowrap">Выйти из аккаунта</button>
            </form>
        </div>
    </div>
    {{-- Нижняя строка: nav-ссылки. При нехватке ширины — горизонтальный скролл, без переноса. --}}
    <nav class="container-page pb-3 -mt-1 overflow-x-auto [&::-webkit-scrollbar]:hidden [scrollbar-width:none]" aria-label="Админ-навигация">
        <ul class="flex flex-nowrap gap-x-4 text-body-sm whitespace-nowrap">
            <li><a href="{{ route('admin.products.index') }}" class="hover:text-accent whitespace-nowrap">Каталог</a></li>
            <li><a href="{{ route('admin.categories.index') }}" class="hover:text-accent whitespace-nowrap">Категории</a></li>
            <li><a href="{{ route('admin.banners.index') }}" class="hover:text-accent whitespace-nowrap">Баннеры</a></li>
            <li><a href="{{ route('admin.promotions.index') }}" class="hover:text-accent whitespace-nowrap">Акции</a></li>
            <li><a href="{{ route('admin.orders.index') }}" class="hover:text-accent whitespace-nowrap">Заказы</a></li>
            <li><a href="{{ route('admin.pages.index') }}" class="hover:text-accent whitespace-nowrap">Страницы</a></li>
            <li><a href="{{ route('admin.blog.index') }}" class="hover:text-accent whitespace-nowrap">Блог</a></li>
            <li><a href="{{ route('admin.reviews.index') }}" class="hover:text-accent whitespace-nowrap">Отзывы</a></li>
            <li><a href="{{ route('admin.users.index') }}" class="hover:text-accent whitespace-nowrap">Пользователи</a></li>
            <li><a href="{{ route('admin.delivery-regions.index') }}" class="hover:text-accent whitespace-nowrap">Регионы</a></li>
            <li><a href="{{ route('admin.settings.show') }}" class="hover:text-accent whitespace-nowrap">Настройки</a></li>
            <li><a href="{{ route('admin.analytics.index') }}" class="hover:text-accent whitespace-nowrap">Аналитика</a></li>
        </ul>
    </nav>
</header>
<main class="container-page py-8">
    @if (session('status'))
        <div class="mb-4 rounded-2xl bg-green-50 text-green-900 px-4 py-3 text-body-sm">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-2xl bg-red-50 text-red-900 px-4 py-3 text-body-sm">{{ session('error') }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
