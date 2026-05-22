# Plumbing.Shop — интернет-магазин сантехники

Учебный проект на **Laravel 11 + PHP 8.2 + Tailwind 3**. 14 модулей, 254 теста, демо-данные на 50 товаров с Unsplash CDN.

## Стек

- **Backend:** Laravel 11, PHP 8.2+
- **Frontend:** Blade + Tailwind 3, Vite
- **БД:** SQLite (dev) / PostgreSQL (production на Render)
- **Тесты:** PHPUnit + eris (property-based), 254 проходят
- **Дополнительно:** intervention/image (image pipeline), cocur/slugify (URL-slug)

## Запуск локально

```bash
git clone https://github.com/shxpe0x/plumbing-shop-laravel.git
cd plumbing-shop-laravel

composer install
npm install
cp .env.example .env
php artisan key:generate

php artisan migrate:fresh --seed
npm run build

php -S 127.0.0.1:8765 -t public
# или
php artisan serve
```

Открой [http://127.0.0.1:8765](http://127.0.0.1:8765).

## Тестовые учётки

Пароль для всех — `password`.

| Email | Роль |
|---|---|
| `admin@plumbing.local` | Администратор (`/admin`) |
| `manager@plumbing.local` | Контент-менеджер (`/admin/blog`) |
| `customer@plumbing.local` | Покупатель (`/account`) |

## Деплой на Render

1. Подключи репозиторий к Render.com → New → Blueprint
2. Render распознает `render.yaml` и поднимет:
   - Web service (Docker, PHP 8.2 builtin server)
   - Postgres (free tier)
3. После первого деплоя сервис автоматически выполнит миграции и сидинг (через entrypoint.sh)

Готовый URL вида `https://plumbing-shop.onrender.com`.

## Структура

```
app/Modules/{Catalog,Cart,Order,Account,Auth,Search,Content,Review,Feedback,
              Notification,Analytics,SEO,Storefront,AdminPanel}
resources/views/{layouts,partials,catalog,account,admin,...}
database/{migrations,seeders,factories}
tests/{Feature,Unit,Properties}
```

## Тесты

```bash
php artisan test
php artisan test --filter Property    # только property-based
```

## Лицензия

MIT
