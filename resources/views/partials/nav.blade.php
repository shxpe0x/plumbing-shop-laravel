{{-- Шапка/меню Storefront.
     Req 2.1: ровно 8 пунктов в фиксированном порядке.
     Req 2.3: активный пункт выделен ≥2 признаками (цвет + подчёркивание).
     Req 19.2-19.3: бургер-меню при ≤768px, развёрнутое при >768px.
--}}
@php
    $current = request()->path() === '/' ? 'home' : explode('/', request()->path())[0];
    $items = [
        ['key' => 'home',     'label' => 'Главная',           'url' => '/'],
        ['key' => 'catalog',  'label' => 'Каталог товаров',   'url' => '/catalog'],
        ['key' => 'about',    'label' => 'О нас',             'url' => '/about'],
        ['key' => 'delivery', 'label' => 'Доставка и оплата', 'url' => '/delivery'],
        ['key' => 'warranty', 'label' => 'Гарантия и возврат','url' => '/warranty'],
        ['key' => 'contacts', 'label' => 'Контакты',          'url' => '/contacts'],
        ['key' => 'blog',     'label' => 'Блог',              'url' => '/blog'],
        ['key' => 'reviews',  'label' => 'Отзывы',            'url' => '/reviews'],
    ];
    $authUser = auth()->user();
@endphp

<header class="border-b border-ink/10 bg-canvas">
    {{-- Топ-бар: акция/уведомление с возможностью закрыть --}}
    <div id="promo-bar" class="bg-ink text-canvas text-caption" data-promo-bar>
        <div class="container-page py-2 flex items-center justify-center gap-3 relative">
            <span>Бесплатная доставка по Москве при заказе от 10 000 ₽</span>
            <button type="button"
                    data-promo-close
                    aria-label="Закрыть"
                    class="absolute right-2 top-1/2 -translate-y-1/2 hover:opacity-70 transition-opacity">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Скрипт скрывает плашку до отрисовки, если она ранее закрыта (no-flicker). --}}
    <script>
        (function () {
            try {
                if (localStorage.getItem('promo-bar-dismissed') === '1') {
                    var bar = document.getElementById('promo-bar');
                    if (bar) bar.style.display = 'none';
                }
            } catch (e) {}
        })();
    </script>

    <nav class="container-page py-4 grid grid-cols-[auto_1fr_auto] items-center gap-x-6" aria-label="Главная навигация">
        {{-- Колонка 1: Лого --}}
        <a href="/" class="text-h4 font-display font-bold tracking-tight shrink-0 whitespace-nowrap">PLUMBING.SHOP</a>

        {{-- Колонка 2: Десктопное меню (центр, justify-center распределяет пункты равномерно) --}}
        <ul class="hidden lg:flex justify-center items-center gap-x-5 xl:gap-x-7 text-[15px]">
            @foreach ($items as $item)
                @php $isActive = $current === $item['key']; @endphp
                <li>
                    <a href="{{ $item['url'] }}"
                       @class([
                           'whitespace-nowrap py-1 transition-colors',
                           'text-accent font-semibold border-b-2 border-accent' => $isActive,
                           'text-ink hover:text-accent' => ! $isActive,
                       ])
                       @if($isActive) aria-current="page" @endif>
                        {{ $item['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>

        {{-- На мобильном (<lg) — пустая средняя колонка (1fr), чтобы лого и иконки оставались по краям. --}}
        <span class="lg:hidden" aria-hidden="true"></span>

        {{-- Колонка 3: Действия (поиск, админка/аккаунт, корзина, бургер) --}}
        <div class="flex items-center gap-3 justify-self-end shrink-0">
            {{-- Поиск в шапке (Req 9.1) — на десктопе виден инпут, на мобильном — иконка. --}}
            <form action="/search" method="GET" role="search" class="hidden md:flex items-center" data-search-form>
                <label for="header-search" class="sr-only">Поиск по сайту</label>
                <div class="relative">
                    <input id="header-search"
                           type="search"
                           name="q"
                           value="{{ request('q') }}"
                           minlength="1"
                           maxlength="100"
                           placeholder="Поиск товаров…"
                           autocomplete="off"
                           class="rounded-pill bg-canvas-soft border-0 pl-10 pr-4 py-2 text-body-sm w-56 lg:w-64 focus:ring-2 focus:ring-accent"
                           data-search-input>
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-ink-muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/>
                    </svg>
                    <div class="absolute left-0 right-0 top-full mt-1 bg-canvas border border-ink/10 rounded-2xl shadow-card overflow-hidden hidden z-40"
                         data-search-suggest>
                    </div>
                </div>
            </form>
            @auth
                @if ($authUser?->isAdministrator())
                    <a href="{{ route('admin.dashboard') }}"
                       class="hidden md:inline-flex items-center gap-1 rounded-pill bg-accent text-canvas px-3 py-1.5 text-body-sm font-semibold hover:bg-accent-dark transition whitespace-nowrap"
                       title="Перейти в админ-панель">
                        Админка
                    </a>
                @elseif ($authUser?->isContentManager())
                    <a href="{{ route('admin.blog.index') }}"
                       class="hidden md:inline-flex items-center gap-1 rounded-pill bg-accent text-canvas px-3 py-1.5 text-body-sm font-semibold hover:bg-accent-dark transition whitespace-nowrap"
                       title="Управление контентом">
                        Контент
                    </a>
                @endif
            @endauth

            @guest
                <a href="/login" class="hidden md:inline text-body-sm hover:text-accent whitespace-nowrap">Войти</a>
                <a href="/register" class="hidden md:inline text-body-sm hover:text-accent whitespace-nowrap">Регистрация</a>
            @else
                @php
                    $isAdminArea = $authUser->isAdministrator() || $authUser->isContentManager();
                    $accountLabel = $isAdminArea ? 'Админ-панель' : 'Личный кабинет';
                    $accountHref = $isAdminArea ? '/admin' : '/account';
                @endphp

                <div class="relative" data-user-menu>
                    <button type="button"
                            class="flex items-center gap-2 hover:text-accent whitespace-nowrap"
                            aria-haspopup="menu"
                            aria-expanded="false"
                            data-user-menu-toggle>
                        @if ($isAdminArea)
                            {{-- Иконка щита для администратора --}}
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M12 2l8 4v6c0 5-3.5 9-8 10-4.5-1-8-5-8-10V6l8-4z"/>
                            </svg>
                        @else
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        @endif
                        <span class="hidden md:inline text-body-sm">{{ $accountLabel }}</span>
                    </button>

                    <div class="absolute right-0 mt-2 w-56 bg-canvas border border-ink/10 rounded-2xl shadow-card py-2 z-50 hidden"
                         role="menu"
                         data-user-menu-panel>
                        @if ($isAdminArea)
                            <a href="/admin" class="block px-4 py-2 text-body-sm hover:bg-canvas-soft" role="menuitem">Админ-панель</a>
                            <a href="/" class="block px-4 py-2 text-body-sm hover:bg-canvas-soft" role="menuitem">Перейти на сайт</a>
                            <hr class="my-1 border-ink/10">
                        @else
                            <a href="/account" class="block px-4 py-2 text-body-sm hover:bg-canvas-soft" role="menuitem">Личный кабинет</a>
                            <a href="/account/profile" class="block px-4 py-2 text-body-sm hover:bg-canvas-soft" role="menuitem">Профиль</a>
                            <a href="/account/orders" class="block px-4 py-2 text-body-sm hover:bg-canvas-soft" role="menuitem">Мои заказы</a>
                            <hr class="my-1 border-ink/10">
                        @endif
                        <form action="{{ route('auth.logout') }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="w-full text-left px-4 py-2 text-body-sm hover:bg-canvas-soft text-danger"
                                    role="menuitem">
                                Выйти
                            </button>
                        </form>
                    </div>
                </div>
            @endguest

            <a href="/cart" aria-label="Корзина" class="hover:text-accent">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 9m12-9l2 9M9 21a1 1 0 11-2 0 1 1 0 012 0zm10 0a1 1 0 11-2 0 1 1 0 012 0z"/>
                </svg>
            </a>
            {{-- Бургер для мобильного меню --}}
            <button type="button"
                    class="lg:hidden p-2 -mr-2"
                    aria-label="Открыть меню"
                    onclick="document.getElementById('mobile-menu').classList.toggle('hidden')">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
        </div>
    </nav>

    {{-- Мобильное меню --}}
    <div id="mobile-menu" class="lg:hidden hidden border-t border-ink/10 bg-canvas">
        <ul class="container-page py-4 flex flex-col gap-3">
            <li>
                <form action="/search" method="GET" role="search" class="flex items-center gap-2 mb-2">
                    <label for="mobile-search" class="sr-only">Поиск по сайту</label>
                    <input id="mobile-search" type="search" name="q" value="{{ request('q') }}"
                           minlength="1" maxlength="100" placeholder="Поиск товаров…"
                           class="input-pill flex-1">
                    <button type="submit" class="btn-primary">Найти</button>
                </form>
            </li>
            @foreach ($items as $item)
                @php $isActive = $current === $item['key']; @endphp
                <li>
                    <a href="{{ $item['url'] }}"
                       @class([
                           'block py-2 text-body',
                           'text-accent font-semibold' => $isActive,
                       ])
                       @if($isActive) aria-current="page" @endif>
                        {{ $item['label'] }}
                    </a>
                </li>
            @endforeach

            {{-- Дополнительные ссылки на блог и отзывы (раньше были в основном меню) --}}
            <li><a href="/blog" class="block py-2 text-body">Блог</a></li>
            <li><a href="/reviews" class="block py-2 text-body">Отзывы</a></li>

            @guest
                <li class="border-t pt-3 mt-2">
                    <a href="/login" class="block py-2 text-body">Войти</a>
                    <a href="/register" class="block py-2 text-body">Регистрация</a>
                </li>
            @else
                <li class="border-t pt-3 mt-2">
                    @if ($authUser->isAdministrator())
                        <a href="{{ route('admin.dashboard') }}" class="block py-2 text-body font-semibold text-accent">Админ-панель</a>
                    @elseif ($authUser->isContentManager())
                        <a href="{{ route('admin.blog.index') }}" class="block py-2 text-body font-semibold text-accent">Управление контентом</a>
                    @else
                        <a href="/account" class="block py-2 text-body">Личный кабинет</a>
                        <a href="/account/profile" class="block py-2 text-body">Профиль</a>
                        <a href="/account/orders" class="block py-2 text-body">Мои заказы</a>
                    @endif
                    <form action="{{ route('auth.logout') }}" method="POST">@csrf
                        <button class="block py-2 text-body text-danger">Выйти</button>
                    </form>
                </li>
            @endguest
        </ul>
    </div>

    {{-- Скрипты для интерактивов: dropdown-меню пользователя и закрытие промо-плашки. --}}
    <script>
        (function () {
            // 1. Закрытие промо-плашки.
            var bar = document.getElementById('promo-bar');
            var btn = bar ? bar.querySelector('[data-promo-close]') : null;
            if (btn) {
                btn.addEventListener('click', function () {
                    if (bar) bar.style.display = 'none';
                    try { localStorage.setItem('promo-bar-dismissed', '1'); } catch (e) {}
                });
            }

            // 2. Dropdown-меню пользователя.
            var menu = document.querySelector('[data-user-menu]');
            if (menu) {
                var toggle = menu.querySelector('[data-user-menu-toggle]');
                var panel = menu.querySelector('[data-user-menu-panel]');
                if (toggle && panel) {
                    toggle.addEventListener('click', function (e) {
                        e.stopPropagation();
                        var isOpen = !panel.classList.contains('hidden');
                        panel.classList.toggle('hidden', isOpen);
                        toggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                    });
                    document.addEventListener('click', function (e) {
                        if (! menu.contains(e.target)) {
                            panel.classList.add('hidden');
                            toggle.setAttribute('aria-expanded', 'false');
                        }
                    });
                }
            }

            // 3. Поиск-саджест в шапке (Req 9.2 — debounce 250мс, ≤10 элементов).
            var searchForm = document.querySelector('[data-search-form]');
            if (searchForm) {
                var input = searchForm.querySelector('[data-search-input]');
                var panel = searchForm.querySelector('[data-search-suggest]');
                var timer = null;
                var lastQ = '';

                var hide = function () { if (panel) panel.classList.add('hidden'); };

                input.addEventListener('input', function () {
                    var q = input.value.trim();
                    if (q.length < 2 || q.length > 100 || q === lastQ) {
                        if (q.length < 2) hide();
                        return;
                    }
                    lastQ = q;
                    if (timer) clearTimeout(timer);
                    timer = setTimeout(function () {
                        fetch('/search/suggest?q=' + encodeURIComponent(q), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                            credentials: 'same-origin',
                        })
                        .then(function (r) { return r.ok ? r.json() : { items: [] }; })
                        .then(function (json) {
                            if (! panel) return;
                            var items = (json && json.items) ? json.items : [];
                            if (items.length === 0) { hide(); return; }
                            panel.innerHTML = items.map(function (it) {
                                var name  = String(it.name || '').replace(/[<>&"]/g, function (c) {
                                    return { '<':'&lt;', '>':'&gt;', '&':'&amp;', '"':'&quot;' }[c];
                                });
                                var brand = String(it.brand || '').replace(/[<>&"]/g, function (c) {
                                    return { '<':'&lt;', '>':'&gt;', '&':'&amp;', '"':'&quot;' }[c];
                                });
                                var url = String(it.url || '#');
                                return '<a href="' + url + '" class="block px-4 py-2 text-body-sm hover:bg-canvas-soft border-b border-ink/5 last:border-b-0">'
                                    + '<span class="font-medium">' + name + '</span>'
                                    + '<span class="block text-caption text-ink-muted">' + brand + '</span>'
                                    + '</a>';
                            }).join('');
                            panel.classList.remove('hidden');
                        })
                        .catch(function () { hide(); });
                    }, 250);
                });
                document.addEventListener('click', function (e) {
                    if (! searchForm.contains(e.target)) hide();
                });
                input.addEventListener('focus', function () {
                    if (input.value.trim().length >= 2 && panel && panel.innerHTML.trim() !== '') {
                        panel.classList.remove('hidden');
                    }
                });
            }
        })();
    </script>
</header>
