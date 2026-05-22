# Production-image для Plumbing.Shop.
# Используется Render-ом по render.yaml (runtime: docker).
# Можно собирать локально: `docker build -t plumbing-shop .`

FROM php:8.2-cli-alpine AS php-base

RUN apk add --no-cache \
        bash git curl unzip \
        libpng libpng-dev \
        libjpeg-turbo-dev \
        libwebp-dev \
        freetype-dev \
        oniguruma-dev \
        icu-dev \
        zlib-dev \
        sqlite-dev \
        postgresql-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j$(nproc) gd intl pdo_pgsql pdo_sqlite mbstring bcmath \
    && rm -rf /var/cache/apk/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ---- Сборка фронта ---------------------------------------------------------
FROM node:20-alpine AS node-build
WORKDIR /app
COPY package.json package-lock.json* ./
RUN npm ci
COPY . .
RUN npm run build

# ---- Финальный образ -------------------------------------------------------
FROM php-base AS app

WORKDIR /var/www/html

# PHP-зависимости
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts \
    && composer clear-cache

# Исходники + собранный фронт
COPY . .
COPY --from=node-build /app/public/build ./public/build

# Финальная подготовка прав на storage / bootstrap/cache
RUN mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && composer dump-autoload --optimize --no-dev

# Render выдаёт PORT в env
ENV PORT=10000
EXPOSE 10000

# Стартовый скрипт: миграции + storage:link + builtin php server
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
