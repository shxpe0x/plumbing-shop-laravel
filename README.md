# Plumbing.Shop

Интернет-магазин сантехники на Laravel 11. Property-based тесты, админ-панель, демо-данные.

**Online demo:** TBD (после деплоя на Render → ссылка появится здесь).

## Стек

- Laravel 11, PHP 8.4
- Tailwind CSS 3 + Vite
- БД: MySQL 8 / SQLite (локально), PostgreSQL 16 (production на Render)
- 14 модулей внутри `app/Modules/*` (Auth, Catalog, Cart, Order, AdminPanel, Analytics и др.)
- 254+ тестов (PHPUnit + property-based через `pestphp/pest-plugin-faker`)

## Локальный запуск

```powershell
composer install
npm ci
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php -S 127.0.0.1:8765 -t public
```

Открой http://127.0.0.1:8765/.

### Тестовые аккаунты (пароль: `password`)

| Email                       | Роль                |
|-----------------------------|---------------------|
| admin@plumbing.local        | Администратор       |
| manager@plumbing.local      | Контент-менеджер    |
| customer@plumbing.local     | Покупатель          |

## Тесты

```powershell
php artisan test
```

## Деплой на Render.com

1. Зарегистрируйся на https://render.com и подключи свой GitHub-аккаунт.
2. **New → Blueprint** → выбери репозиторий `plumbing-shop`.
3. Render прочитает `render.yaml` и автоматически создаст web-сервис + БД Postgres.
4. Через 5–7 минут сайт будет доступен на `https://plumbing-shop.onrender.com`.
5. На бесплатном плане Render усыпляет сервер после 15 минут простоя — первый запрос после паузы займёт 30–60 секунд.

Сборка идёт через `Dockerfile` в корне проекта; миграции и сидеры запускаются на старте контейнера.

## Структура проекта

```
app/Modules/        # 14 функциональных модулей (Catalog, Auth, Cart, Order, …)
resources/views/    # Blade-шаблоны (storefront + admin)
resources/css/      # Tailwind entry
resources/js/       # Vite entry, маски форм
database/migrations # 28 миграций
database/seeders    # Демо-данные (категории, товары, пользователи, отзывы)
tests/              # PHPUnit + property-based тесты
```

## Лицензия

MIT.
