<?php

declare(strict_types=1);

namespace App\Modules\Storefront\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AdminPanel\Models\Setting;
use App\Modules\Content\Models\Page;
use Illuminate\View\View;

/**
 * StaticPagesController — информационные страницы:
 *  - «О нас»               (Req 11.1)
 *  - «Доставка и оплата»  (Req 11.2)
 *  - «Гарантия и возврат» (Req 11.3, ≤14 дней)
 *  - «Контакты»            (Req 11.4–11.6)
 *
 * Каждая страница берёт контент из таблицы `pages` (если запись есть и
 * is_published=true), иначе показывает дефолтный шаблон с базовым текстом.
 */
final class StaticPagesController extends Controller
{
    public function about(): View
    {
        return $this->render('about', 'О нас', $this->defaultAbout());
    }

    public function delivery(): View
    {
        return $this->render('delivery', 'Доставка и оплата', $this->defaultDelivery());
    }

    public function warranty(): View
    {
        return $this->render('warranty', 'Гарантия и возврат', $this->defaultWarranty());
    }

    public function contacts(): View
    {
        $settings = Setting::current();

        return view('static.contacts', [
            'title'    => 'Контакты',
            'page'     => $this->loadPage('contacts'),
            'settings' => $settings,
            'defaultBody' => $this->defaultContacts(),
        ]);
    }

    private function render(string $slug, string $title, string $defaultBody): View
    {
        return view('static.page', [
            'title'       => $title,
            'page'        => $this->loadPage($slug),
            'defaultBody' => $defaultBody,
        ]);
    }

    private function loadPage(string $slug): ?Page
    {
        return Page::query()->where('slug', $slug)->where('is_published', true)->first();
    }

    private function defaultAbout(): string
    {
        return <<<HTML
<h2>История компании</h2>
<p>Plumbing.Shop работает с 2010 года. Мы поставляем сантехнику для дома и бизнеса по всей России.</p>
<h2>Наши преимущества</h2>
<ul>
    <li>Только сертифицированные товары от проверенных производителей.</li>
    <li>Удобная доставка и быстрая обработка заказов.</li>
    <li>Гарантия от производителя на каждую позицию.</li>
</ul>
<h2>Сертификаты качества</h2>
<p>Вся продукция прошла сертификацию в РФ и соответствует требованиям ГОСТ и ТР ТС.</p>
HTML;
    }

    private function defaultDelivery(): string
    {
        return <<<HTML
<h2>Способы доставки</h2>
<ul>
    <li><strong>По Москве:</strong> курьером, 1–2 рабочих дня, тариф от 500 ₽.</li>
    <li><strong>По регионам:</strong> ТК, 3–14 рабочих дней, тариф рассчитывается при оформлении.</li>
    <li><strong>Самовывоз:</strong> бесплатно, со склада в Москве.</li>
</ul>
<h2>Способы оплаты</h2>
<ul>
    <li>Онлайн-оплата картой.</li>
    <li>Оплата при получении.</li>
</ul>
HTML;
    }

    private function defaultWarranty(): string
    {
        return <<<HTML
<h2>Гарантия</h2>
<p>На всю продукцию действует гарантия от производителя — минимум 12 месяцев.</p>
<h2>Возврат</h2>
<p>Срок подачи заявления на возврат — не более 14 календарных дней с момента получения товара.
Возврату подлежат товары в полной комплектации, без следов эксплуатации.</p>
<h2>Условия возврата</h2>
<ul>
    <li>Сохранена заводская упаковка.</li>
    <li>Сохранён товарный вид.</li>
    <li>Имеется документ, подтверждающий покупку.</li>
</ul>
HTML;
    }

    private function defaultContacts(): string
    {
        return <<<HTML
<p>Свяжитесь с нами удобным способом. Будем рады ответить на ваши вопросы.</p>
HTML;
    }
}
