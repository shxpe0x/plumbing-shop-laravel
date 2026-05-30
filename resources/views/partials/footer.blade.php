{{-- Подвал Storefront.
     Структура взята из SHOP.CO кита: подписка → 4 колонки ссылок → копирайт.
     Адаптировано под Plumbing_Shop: ссылки на разделы магазина и контакты.
--}}
<footer class="mt-20 bg-canvas-soft">
    {{-- Колонки --}}
    <div class="container-page py-10">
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
