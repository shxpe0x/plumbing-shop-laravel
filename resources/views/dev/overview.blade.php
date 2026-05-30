@extends('layouts.dev')

@section('title', 'Plumbing.Shop — техническое описание проекта')

@section('content')
    <header class="border-b border-ink/10 pb-6 mb-10">
        <p class="text-body-sm text-ink-muted">Скрытая страница • не индексируется • не отображается в навигации</p>
        <h1 class="font-display mt-2">Plumbing.Shop — техническое описание</h1>
        <p class="mt-3 text-body-lg text-ink-muted">
            Полный обзор стека, архитектуры, модулей, базы данных, тестов и инфраструктуры
            запуска. Документ выдержан в режиме «всё, что нужно для практики и защиты»:
            что использовано, как реализовано и почему именно так.
        </p>
    </header>

    <nav class="doc-toc bg-canvas-soft rounded-2xl p-6 mb-10" aria-label="Содержание">
        <h2 class="text-h4 font-bold mb-3">Содержание</h2>
        <a href="#stack">1. Технологический стек</a>
        <a href="#architecture">2. Архитектура и модули</a>
        <a href="#runtime">3. Жизненный цикл запроса</a>
        <a href="#data">4. Модель данных и миграции</a>
        <a href="#auth">5. Аутентификация и роли</a>
        <a href="#catalog">6. Каталог, поиск и SEO</a>
        <a href="#cart-checkout">7. Корзина и оформление заказа</a>
        <a href="#admin">8. Админ-панель</a>
        <a href="#analytics">9. Аналитика и блог</a>
        <a href="#images">10. Картинки и плейсхолдеры</a>
        <a href="#testing">11. Тестирование и PBT</a>
        <a href="#infra">12. Локальный запуск, ngrok, скрипты</a>
        <a href="#decisions">13. Ключевые архитектурные решения</a>
        <a href="#layout">14. Структура каталогов</a>
    </nav>

    <article class="doc-prose">

        <section id="stack">
            <h2>1. Технологический стек</h2>

            <h3>Backend</h3>
            <ul>
                <li><b>PHP 8.2+</b> с строгой типизацией (<code>declare(strict_types=1)</code>) и readonly-свойствами в DTO.</li>
                <li><b>Laravel 11</b> в новой «slim»-структуре: единый <code>bootstrap/app.php</code> вместо kernel-файлов,
                    middleware регистрируется флюент-API <code>Application::configure()</code>.</li>
                <li><b>Eloquent ORM</b> для моделей, билдеры запросов в репозиториях/сервисах для тяжёлых выборок.</li>
                <li><b>Spatie / cocur/slugify</b> для генерации SEO-friendly slug-ов с поддержкой кириллицы (ruleset «russian»).</li>
                <li><b>Intervention Image</b> для серверной обработки загруженных фото товаров (resize, format-check).</li>
                <li><b>Laravel queue (database driver)</b> — тяжёлые задачи (запись просмотров страниц, нотификации) уходят в очередь.</li>
            </ul>

            <h3>Frontend</h3>
            <ul>
                <li><b>Blade-шаблоны</b>, организованные по модулям <code>resources/views/&lt;module&gt;/</code>.</li>
                <li><b>Tailwind CSS</b> + кастомные дизайн-токены (<code>tailwind.config.js</code> и <code>resources/css/app.css</code>):
                    палитра <code>canvas/ink/accent</code>, типографика <code>display/h1..h4/body-lg</code>, утилиты <code>btn-primary/input-pill/rounded-pill</code>.</li>
                <li><b>Vite</b> как сборщик ассетов (<code>laravel-vite-plugin</code>).</li>
                <li><b>Axios</b> для AJAX (корзина, чат, обратный звонок); CSRF-токен прокидывается через <code>&lt;meta name="csrf-token"&gt;</code>.</li>
                <li>Маленькие vanilla-скрипты: маска телефона, drawer-меню, sticky-сводка корзины. Никакого тяжёлого SPA-фреймворка — это интернет-магазин, ему достаточно классической HTML-навигации.</li>
            </ul>

            <h3>Хранилище</h3>
            <ul>
                <li><b>SQLite</b> для локальной разработки (без MySQL-сервиса) — файл <code>database/database.sqlite</code>.</li>
                <li><b>MySQL 8.0</b> (InnoDB, utf8mb4) ожидается в проде — <code>.env</code> содержит закомментированную секцию.</li>
                <li><b>Файловое хранилище</b>: фотки и сидовые плейсхолдеры лежат в <code>storage/app/public</code>,
                    отдаются наружу через симлинк <code>public/storage</code>.</li>
            </ul>

            <h3>Инфраструктура</h3>
            <ul>
                <li><b>Встроенный PHP dev-server</b> (<code>php -S 0.0.0.0:8889 -t public</code>) для локального запуска.</li>
                <li><b>Ngrok</b> с конфигом <code>~/.ngrok/ngrok.yml</code>, два туннеля одновременно: <code>kursovaya</code> (закреплённый домен) и <code>praktika</code> (случайный URL).</li>
                <li><b>Docker</b>: <code>Dockerfile</code> + <code>docker/entrypoint.sh</code> для прод-деплоя; <code>render.yaml</code> для PaaS на Render.com.</li>
            </ul>
        </section>

        <section id="architecture">
            <h2>2. Архитектура и модули</h2>

            <p>Проект собран как <b>модульный монолит</b>: вся функциональность поделена на бизнес-модули
                в <code>app/Modules/&lt;Module&gt;/</code>, каждый с собственной структурой:</p>

            <pre><code>app/Modules/&lt;Module&gt;/
├── Http/
│   ├── Controllers/   — контроллеры HTTP-запросов
│   ├── Requests/      — FormRequest валидация
│   └── Middleware/    — модульные middleware
├── Models/            — Eloquent-модели
├── Services/          — бизнес-логика, тонкие сервисы
├── Resources/views/   — Blade-шаблоны модуля
└── Jobs/ Console/     — фоновые задачи / artisan-команды (если нужны)</code></pre>

            <h3>Список модулей</h3>
            <table>
                <thead><tr><th>Модуль</th><th>Назначение</th></tr></thead>
                <tbody>
                    <tr><td><code>Storefront</code></td><td>Главная, статические страницы (about/delivery/warranty/contacts)</td></tr>
                    <tr><td><code>Catalog</code></td><td>Категории, товары, баннеры, акции, изображения</td></tr>
                    <tr><td><code>Search</code></td><td>Поиск с автоподсказками и троттлингом</td></tr>
                    <tr><td><code>Cart</code></td><td>Корзина (guest и user, мерж при логине)</td></tr>
                    <tr><td><code>Order</code></td><td>Чекаут, оформление, история статусов, отмена</td></tr>
                    <tr><td><code>Account</code></td><td>Личный кабинет: заказы, избранное, профиль</td></tr>
                    <tr><td><code>Auth</code></td><td>Регистрация, логин, сброс пароля, троттлинг и логирование попыток</td></tr>
                    <tr><td><code>Review</code></td><td>Отзывы магазина и товаров с модерацией</td></tr>
                    <tr><td><code>Feedback</code></td><td>Обратный звонок и форма контактов</td></tr>
                    <tr><td><code>Content</code></td><td>Блог-посты, статические страницы (page versions)</td></tr>
                    <tr><td><code>Notification</code></td><td>Системные уведомления (заказы, статусы)</td></tr>
                    <tr><td><code>Analytics</code></td><td>Просмотры страниц, отчёты для админа</td></tr>
                    <tr><td><code>SEO</code></td><td>Sitemap, robots, meta-теги</td></tr>
                    <tr><td><code>AdminPanel</code></td><td>Управление товарами/контентом/заказами/пользователями/настройками</td></tr>
                </tbody>
            </table>

            <p><b>Почему так:</b> модульный монолит даёт чёткие границы между доменами без оверхеда микросервисов.
                Это нужная архитектура для интернет-магазина средней сложности: легко искать код, удобно тестировать
                (тесты тоже разложены по модулям в <code>tests/Feature/&lt;Module&gt;/</code>), не требует оркестрации.</p>
        </section>

        <section id="runtime">
            <h2>3. Жизненный цикл запроса</h2>

            <ol>
                <li>Запрос приходит в <code>public/index.php</code>, бутстрапит <code>bootstrap/app.php</code>.</li>
                <li><b>Конфигурация в <code>bootstrap/app.php</code>:</b>
                    <ul>
                        <li><code>trustProxies(at: '*', headers: ALL FORWARDED)</code> — Laravel доверяет ngrok как прокси и понимает, что внешний URL — HTTPS. Без этого ссылки <code>route()/url()</code> ломались бы и cookie не приходили с <code>Secure</code>.</li>
                        <li>В web-стек добавлен <code>TrackPageView</code> middleware — собирает анонимные просмотры страниц для аналитики, кладёт запись в очередь, не блокирует ответ.</li>
                        <li>Зарегистрирован alias <code>role:&lt;name&gt;</code> для проверки роли (Req 18.5).</li>
                        <li><code>redirectGuestsTo()</code> возвращает <code>route('auth.login.show')</code> с сохранением intended URL (Req 20.6).</li>
                    </ul>
                </li>
                <li>Маршрутизация — все маршруты в <code>routes/web.php</code>, по доменным секциям: Storefront, Auth, Account, Admin, SEO.</li>
                <li>Контроллер вызывает сервис своего модуля. Сервисы — тонкие классы без зависимостей на HTTP-слой.</li>
                <li>Eloquent или DB-builder работает с моделью.</li>
                <li>Контроллер возвращает Blade-вид. Лэйаут <code>layouts/app.blade.php</code> отдаёт один <code>&lt;main&gt;</code> и один <code>&lt;h1&gt;</code> на странице (Req 21.3 — SEO-семантика).</li>
            </ol>
        </section>

        <section id="data">
            <h2>4. Модель данных и миграции</h2>

            <p>Все миграции лежат в <code>database/migrations/</code> с датами 2025-01-15 (базовый набор) и 2026-05-22 (доводка).</p>

            <h3>Ключевые таблицы</h3>
            <ul>
                <li><code>users</code> — расширена полями <code>full_name</code>, <code>phone</code>, <code>address</code>, <code>role</code> (enum), <code>status</code> (enum), <code>notes</code>. Email уникален по приведённому к lowercase значению.</li>
                <li><code>categories</code> — иерархия (parent_id), уникальный <code>slug</code> и пара <code>(parent_id, name)</code>; добавлено поле <code>image_url</code>.</li>
                <li><code>products</code> + <code>product_images</code> + <code>product_attrs</code> — декомпозиция товара. У <code>product_images</code> есть и <code>path</code> (локальный), и <code>external_url</code> (внешний CDN).</li>
                <li><code>banners</code>, <code>promotions</code>, <code>blog_posts</code> + <code>blog_post_products</code>, <code>delivery_regions</code>.</li>
                <li><code>carts</code> + <code>cart_items</code> — гостевая корзина живёт по сессии, при логине сливается с пользовательской.</li>
                <li><code>orders</code> + <code>order_items</code> + <code>order_status_history</code> — снапшоты цен и количеств в момент заказа, история смены статуса.</li>
                <li><code>reviews</code> с состоянием <code>pending/approved/rejected</code> и причиной отказа (5..500 символов).</li>
                <li><code>auth_tokens</code>, <code>login_attempts</code>, <code>audit_log</code> — безопасность и трассировка.</li>
                <li><code>page_views</code>, <code>notifications</code>, <code>favorites</code>, <code>feedback_requests</code>, <code>settings</code>.</li>
            </ul>

            <h3>Сидеры</h3>
            <p><code>DatabaseSeeder</code> создаёт трёх тестовых пользователей и вызывает в правильном порядке:
                <code>CategorySeeder</code> → <code>SettingsSeeder</code> → демо-данные
                (<code>ProductSeeder</code>, <code>BannerSeeder</code>, <code>PromotionSeeder</code>, <code>ReviewSeeder</code>,
                <code>DeliveryRegionSeeder</code>, <code>BlogPostSeeder</code>, <code>OrderSeeder</code>).
                Под окружением <code>testing</code> демо-данные не запускаются — ускоряет прогон тестов и убирает HTTP-запросы наружу.</p>

            <h3>Тестовые учётки</h3>
            <table>
                <thead><tr><th>Email</th><th>Пароль</th><th>Роль</th></tr></thead>
                <tbody>
                    <tr><td>admin@plumbing.local</td><td>password</td><td>administrator</td></tr>
                    <tr><td>manager@plumbing.local</td><td>password</td><td>content_manager</td></tr>
                    <tr><td>customer@plumbing.local</td><td>password</td><td>customer</td></tr>
                </tbody>
            </table>
        </section>

        <section id="auth">
            <h2>5. Аутентификация и роли</h2>

            <ul>
                <li>Регистрация и логин — в модуле <code>Auth</code>, контроллер <code>AuthController</code>, сервисы <code>AuthService</code>, <code>LoginThrottler</code>, <code>RoleService</code>.</li>
                <li>Пароли — bcrypt (<code>BCRYPT_ROUNDS=12</code> в проде, 4 в тестах).</li>
                <li>Защита от брутфорса: <code>LoginAttempt</code> + троттлинг через rate-limiter в <code>routes/web.php</code> (<code>throttle:login-form/register/password-reset-*</code>).</li>
                <li>Сброс пароля — отдельные токены в таблице <code>auth_tokens</code>, ограниченные по времени и одноразовые.</li>
                <li>Роли проверяются middleware <code>role:administrator,content_manager</code> (alias из <code>bootstrap/app.php</code>).</li>
                <li>При попытке гостя зайти в защищённую зону — редирект на <code>/login</code> с сохранением intended URL (Req 20.6).</li>
            </ul>
        </section>

        <section id="catalog">
            <h2>6. Каталог, поиск и SEO</h2>

            <ul>
                <li>8 верхних категорий + 3 подкатегории «Смесители» — закреплено в <code>CategorySeeder</code> (Req 3.1, 3.2).</li>
                <li>~50 реалистичных товаров в <code>ProductSeeder</code>: realistic-описания, бренды, цены, остатки, привязка к категориям/подкатегориям. Идемпотентность — <code>updateOrCreate</code> по уникальному <code>sku</code>.</li>
                <li>Карточка товара читает <code>$product->images</code>; путь без <code>http(s)</code> оборачивается в <code>asset('storage/'.$path)</code>, иначе — отдаётся как абсолютный URL.</li>
                <li>Поиск (<code>SearchController</code>) — индекс по полям <code>name/sku/brand/description</code> с весами; есть автоподсказки <code>/search/suggest</code> с троттлингом <code>public-search</code>.</li>
                <li>SEO-модуль генерирует <code>sitemap.xml</code> (artisan-команда + крон), отдаёт его потоком из <code>storage/app/sitemap/</code>. <code>robots.txt</code> формируется на лету из текущего <code>APP_URL</code>, запрещает индексацию <code>/admin</code>, <code>/account</code>, <code>/cart</code>, <code>/checkout</code>, <code>/search</code> и <code>/__dev</code>.</li>
            </ul>
        </section>

        <section id="cart-checkout">
            <h2>7. Корзина и оформление заказа</h2>

            <ul>
                <li>Гостевая корзина живёт по session-id, юзер-корзина — по <code>user_id</code>. При логине сервис <code>CartService::merge()</code> сливает их в одну (по <code>product_id</code>), не превышая <code>MAX_QTY</code>.</li>
                <li>Чекаут (<code>CheckoutController</code>) валидирует адрес и регион доставки; снапшотит цены и наименования товаров в <code>order_items</code>, чтобы изменение цены в каталоге не ломало уже оформленный заказ.</li>
                <li>История статусов в <code>order_status_history</code> — каждый переход со временем, исполнителем и опциональным комментарием.</li>
                <li>Покупатель из ЛК может отменить заказ только в статусе <code>created/processing</code> (Req 8.4) — серверная проверка, не клиентская.</li>
            </ul>
        </section>

        <section id="admin">
            <h2>8. Админ-панель</h2>

            <ul>
                <li>Префикс <code>/admin</code>, доступ через роль <code>administrator</code> или (для контента) <code>content_manager</code>.</li>
                <li>CRUD-маршруты по доменам: products, categories, banners, promotions, delivery-regions, orders, users, settings, blog, reviews, pages, analytics.</li>
                <li>Загрузка фото товаров идёт через <code>ProductImageStorageService</code>: проверка mime/размеров/разрешения, ресайз, запись в <code>storage/app/public/products/&lt;id&gt;/</code>.</li>
                <li>Аудит — все админ-действия пишутся в <code>audit_log</code> (actor, action, entity, payload, created_at).</li>
            </ul>
        </section>

        <section id="analytics">
            <h2>9. Аналитика и блог</h2>

            <ul>
                <li><code>TrackPageView</code> middleware (модуль Analytics) — диспатчит job <code>RecordPageView</code>, который пишет в <code>page_views</code>: путь, session-id (хэш), user-agent (нормализованный), реферрер, время.</li>
                <li>Сервис <code>AnalyticsService</code> + <code>DateRange</code> — агрегаты по дням/неделям, топ-страницы, отчёты для админа.</li>
                <li>Блог — модуль Content: 6 готовых статей с реальными фото, категории <code>choice/installation/care/repair/comparison</code>, до 6 связанных товаров на пост.</li>
            </ul>
        </section>

        <section id="images">
            <h2>10. Картинки и плейсхолдеры</h2>

            <p>Все изображения сидов хранятся локально, чтобы сайт не зависел от внешнего CDN.</p>

            <ul>
                <li><b>Команда <code>php artisan seed:local-images</code></b> (см. <code>app/Console/Commands/SeedLocalImages.php</code>):
                    <ul>
                        <li>Скачивает реальные фото с Unsplash + fallback на picsum.photos через <code>cURL</code>.</li>
                        <li>Кладёт их в <code>storage/app/public/seed/{products,banners,blog,categories}</code>.</li>
                        <li>Переписывает ссылки в БД: <code>product_images.path</code>, <code>banners.image_path</code>, <code>blog_posts.cover_image_url</code>, <code>categories.image_url</code> на относительные/абсолютные локальные пути.</li>
                        <li>Если сеть отвалилась — рисует читаемую заглушку через <code>SeedImageGenerator</code> (PHP-GD, без UTF-8 в шрифте, иконки сантехники из примитивов).</li>
                    </ul>
                </li>
                <li><b>Hero на главной</b> — <code>public/images/hero.jpg</code>, подключается напрямую в <code>resources/views/home.blade.php</code>.</li>
                <li><b>Fallback «нет фото»</b> — <code>public/images/no-image.jpg</code>, используется в карточке товара/каталоге/корзине, когда у товара нет ни одной картинки.</li>
                <li>Симлинк <code>public/storage → storage/app/public</code> создаёт <code>php artisan storage:link</code>; команда сидера сама проверяет и при необходимости создаёт его.</li>
            </ul>

            <p><b>Почему так:</b> внешние Unsplash-URL «протухают», часть рубится антибот-проверкой, мобильные сети режут CDN-картинки. Локальные файлы работают всегда — и на 127.0.0.1, и через ngrok, и в офлайне.</p>
        </section>

        <section id="testing">
            <h2>11. Тестирование и PBT</h2>

            <ul>
                <li>PHPUnit 10 + Mockery + nunomaduro/collision для удобного вывода.</li>
                <li><b>Property-based testing</b> через библиотеку <code>giorgiosironi/eris</code>: для критичных инвариантов (цены, остатки, троттлинг, мерж корзин) написаны генераторы и предикаты, чтобы поймать кейсы, которые не покрываются примерным тестом.</li>
                <li>Тесты разложены по модулям: <code>tests/Feature/&lt;Module&gt;/</code>. Например, <code>Auth/RoleMiddlewareTest</code> проверяет, что middleware алиаса <code>role:</code> корректно отдаёт 403 и редиректит гостя на <code>/login</code>.</li>
                <li>Конфиг тестов: <code>phpunit.xml</code>, отдельный <code>.env.testing</code> снижает <code>BCRYPT_ROUNDS</code> и отключает демо-сидеры.</li>
                <li>Статанализ — <b>Larastan</b> (level 6+), форматирование — <b>Laravel Pint</b>.</li>
            </ul>
        </section>

        <section id="infra">
            <h2>12. Локальный запуск, ngrok, скрипты</h2>

            <h3>Скрипты в корне проекта</h3>
            <ul>
                <li><b><code>start.bat</code></b> — поднимает <code>php -S 0.0.0.0:8889 -t public</code> в отдельном окне cmd. Открой <code>http://127.0.0.1:8889</code>.</li>
                <li><b><code>start-ngrok.bat</code></b> — стартует PHP-сервер на 8889 + <code>ngrok start praktika</code>. Случайный публичный URL появится в окне ngrok.</li>
            </ul>

            <h3>Скрипты для одновременной работы с курсовой</h3>
            <ul>
                <li><b><code>../start-all.bat</code></b> — поднимает оба проекта параллельно: курсовую на 8888 и практику на 8889.</li>
                <li><b><code>../start-all-ngrok.bat</code></b> — оба PHP-сервера + один ngrok-агент с двумя туннелями: <code>kursovaya</code> (закреплённый домен) и <code>praktika</code> (случайный URL). Free-тариф разрешает до 3 туннелей в одном агенте.</li>
            </ul>

            <h3>Конфиг ngrok</h3>
            <pre><code>~/.ngrok/ngrok.yml
version: "2"
authtoken: ...
tunnels:
  kursovaya:
    proto: http
    addr: 8888
    domain: swoosh-dancing-circulate.ngrok-free.dev
  praktika:
    proto: http
    addr: 8889</code></pre>

            <h3>Доверие к прокси</h3>
            <p>В <code>bootstrap/app.php</code> вызван <code>$middleware->trustProxies(at: '*', headers: HEADER_FORWARDED | HEADER_X_FORWARDED_FOR | HEADER_X_FORWARDED_HOST | HEADER_X_FORWARDED_PORT | HEADER_X_FORWARDED_PROTO | HEADER_X_FORWARDED_AWS_ELB)</code>. Без этого Laravel считал бы, что схема <code>http</code>, и ломал бы абсолютные ссылки/cookie с <code>Secure</code>.</p>

            <h3>.env переключение</h3>
            <pre><code>APP_URL=http://127.0.0.1:8889
# при показе через ngrok:
# APP_URL=https://&lt;random&gt;.ngrok-free.app</code></pre>
        </section>

        <section id="decisions">
            <h2>13. Ключевые архитектурные решения</h2>

            <table>
                <thead><tr><th>Решение</th><th>Почему</th></tr></thead>
                <tbody>
                    <tr>
                        <td>Модульный монолит вместо микросервисов</td>
                        <td>Магазин средней сложности, одна команда, один деплой; модули дают границы доменов без оркестрационного оверхеда.</td>
                    </tr>
                    <tr>
                        <td>Blade + Tailwind, без SPA-фреймворка</td>
                        <td>Storefront — это контентный сайт. SSR-рендер быстрее, лучше для SEO, проще в поддержке. JS-обвес добавляется точечно (axios, маски, drawer).</td>
                    </tr>
                    <tr>
                        <td>SQLite в dev, MySQL в проде</td>
                        <td>Снимает зависимость локальной разработки от СУБД-сервиса. Совместимость обеспечена через стандартный Eloquent + миграции (никаких raw-MySQL-запросов).</td>
                    </tr>
                    <tr>
                        <td>Снапшоты цен/количеств в order_items</td>
                        <td>Изменение цены в каталоге не должно менять историю заказов; это требование закона о торговле и здравого смысла.</td>
                    </tr>
                    <tr>
                        <td>Гостевая корзина по session-id + merge при логине</td>
                        <td>Не теряем содержимое корзины при регистрации/логине; не требуем заходить, чтобы добавлять товары.</td>
                    </tr>
                    <tr>
                        <td>Локальные плейсхолдеры вместо внешних URL</td>
                        <td>Картинки работают офлайн, через ngrok, через мобильные сети с антибот-фильтрами. Внешние URL Unsplash «протухают».</td>
                    </tr>
                    <tr>
                        <td>Trust proxies для всех заголовков</td>
                        <td>Сайт показываем через ngrok HTTPS — без этого внутренние ссылки и cookie ломаются.</td>
                    </tr>
                    <tr>
                        <td>Один ngrok-агент с двумя туннелями</td>
                        <td>Free-тариф ngrok разрешает до 3 туннелей в одном агенте, но запрещает несколько параллельных агентов. Общий <code>ngrok.yml</code> позволяет курсовой и практике жить одновременно.</td>
                    </tr>
                    <tr>
                        <td>TrackPageView в очередь, не синхронно</td>
                        <td>Аналитика не должна замедлять отдачу страниц; запись в БД делается фоновым воркером.</td>
                    </tr>
                    <tr>
                        <td>Property-based тесты для инвариантов</td>
                        <td>Цены/остатки/корзина имеют сильные математические свойства; PBT генерирует случайные кейсы и часто ловит то, что не приходит в голову при ручных тестах.</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section id="layout">
            <h2>14. Структура каталогов</h2>
            <pre><code>plumbing-shop/
├── app/
│   ├── Console/Commands/SeedLocalImages.php   — генерация/скачивание сидовых картинок
│   ├── Http/Controllers/Controller.php
│   ├── Models/User.php
│   └── Modules/&lt;Module&gt;/                       — бизнес-модули (см. раздел 2)
├── bootstrap/app.php                          — конфиг middleware, trustProxies, role-alias
├── config/                                    — стандартные конфиги Laravel
├── database/
│   ├── factories/                             — фабрики Eloquent
│   ├── migrations/                            — все миграции (2025-01-15 + 2026-05-22)
│   ├── seeders/                               — сидеры по доменам + Helpers/SeedImageGenerator
│   └── database.sqlite                        — локальная БД
├── public/
│   ├── images/{hero.jpg,no-image.jpg}         — статические картинки сайта
│   └── storage → ../storage/app/public        — симлинк
├── resources/
│   ├── css/app.css + tailwind.config.js       — токены и утилиты
│   ├── js/                                    — мелкий JS-обвес
│   └── views/                                 — Blade-шаблоны (включая dev/overview.blade.php)
├── routes/web.php                             — все маршруты
├── storage/app/public/seed/                   — скачанные/сгенерированные плейсхолдеры
├── tests/Feature/&lt;Module&gt;/                    — функциональные тесты по модулям
├── start.bat / start-ngrok.bat                — локальный запуск практики
└── ../start-all*.bat                          — параллельный запуск с курсовой</code></pre>
        </section>

        <footer class="border-t border-ink/10 mt-12 pt-6 text-body-sm text-ink-muted">
            <p>Эта страница доступна только по прямому URL <code>/__dev/overview</code>. На неё нет ссылок в навигации,
                <code>robots.txt</code> запрещает её индексацию, заголовок <code>X-Robots-Tag</code> и meta <code>noindex,nofollow</code> подкрепляют это.</p>
        </footer>

    </article>
@endsection
