#!/bin/sh
set -e

# Кэшируем конфиг/маршруты/виды для прода (повышает RPS)
php artisan config:cache --no-interaction || true
php artisan route:cache --no-interaction || true
php artisan view:cache --no-interaction || true

# Миграции и storage:link — идемпотентны, выполнять при каждом старте безопасно.
php artisan migrate --force --no-interaction
php artisan storage:link --no-interaction || true

# Сидеры — только при первом старте (когда таблица categories пуста).
COUNT=$(php artisan tinker --execute="echo App\Modules\Catalog\Models\Category::count();" 2>/dev/null || echo 0)
if [ "$COUNT" = "0" ]; then
    echo "→ Database is empty, seeding demo data..."
    php artisan db:seed --force --no-interaction || true
fi

# Запуск встроенного PHP-сервера на порту, который выдал Render.
exec php -S 0.0.0.0:${PORT:-10000} -t public public/index.php
