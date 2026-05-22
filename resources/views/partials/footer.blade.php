{{-- Подвал Storefront.
     Структура взята из SHOP.CO кита: подписка → 4 колонки ссылок → копирайт.
     Адаптировано под Plumbing_Shop: ссылки на разделы магазина и контакты.
--}}
<footer class="mt-20 bg-canvas-soft">
    {{-- Блок подписки --}}
    <div class="container-page py-10">
        <div class="bg-ink text-canvas rounded-3xl p-8 md:p-12 grid md:grid-cols-2 gap-6 items-center">
            <h2 class="text-h3 md:text-h2 font-display uppercase">
                Будьте в курсе наших акций и новинок
            </h2>
            <form action="/subscribe" method="POST" class="flex flex-col gap-3 max-w-md md:ml-auto w-full">
                @csrf
                <label for="newsletter-email" class="sr-only">Ваш email</label>
                <input id="newsletter-email" type="email" name="email" required
                       placeholder="Введите ваш email"
                       class="rounded-pill px-5 py-3 text-ink border-0">
                <button class="rounded-pill bg-canvas text-ink font-medium px-5 py-3 hover:bg-canvas-soft transition">
                    Подписаться
                </button>
            </form>
        </div>
    </div>

    {{-- Колонки --}}
    <div class="container-page pb-10">
        <div class="grid grid-cols-2 md:grid-cols-5 gap-8">
            <div class="col-span-2">
                <p class="text-h4 font-display font-bold">PLUMBING.SHOP</p>
                <p class="mt-3 text-body-sm text-ink-muted">
                    Сантехника для дома и бизнеса. Смесители, раковины, унитазы, душевые системы — с гарантией от производителя.
                </p>
            </div>
            <div>
                <p class="text-caption uppercase tracking-wider text-ink-muted">Магазин</p>
                <ul class="mt-3 space-y-2 text-body-sm">
                    <li><a href="/catalog" class="hover:text-accent">Каталог</a></li>
                    <li><a href="/catalog?sort=newest" class="hover:text-accent">Новинки</a></li>
                    <li><a href="/catalog?promo=1" class="hover:text-accent">Акции</a></li>
                </ul>
            </div>
            <div>
                <p class="text-caption uppercase tracking-wider text-ink-muted">Помощь</p>
                <ul class="mt-3 space-y-2 text-body-sm">
                    <li><a href="/delivery" class="hover:text-accent">Доставка и оплата</a></li>
                    <li><a href="/warranty" class="hover:text-accent">Гарантия и возврат</a></li>
                    <li><a href="/contacts" class="hover:text-accent">Контакты</a></li>
                </ul>
            </div>
            <div>
                <p class="text-caption uppercase tracking-wider text-ink-muted">Информация</p>
                <ul class="mt-3 space-y-2 text-body-sm">
                    <li><a href="/about" class="hover:text-accent">О нас</a></li>
                    <li><a href="/blog" class="hover:text-accent">Блог</a></li>
                    <li><a href="/reviews" class="hover:text-accent">Отзывы</a></li>
                </ul>
            </div>
        </div>

        <div class="mt-10 pt-6 border-t border-ink/10 flex flex-col md:flex-row gap-3 items-center justify-between text-body-sm text-ink-muted">
            <p>© {{ date('Y') }} Plumbing_Shop. Все права защищены.</p>
            <p>Россия, Москва · 8 (800) 000-00-00</p>
        </div>
    </div>
</footer>
