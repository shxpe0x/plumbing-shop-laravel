FROM php:8.4-cli-alpine

RUN apk add --no-cache \
    nginx \
    nodejs \
    npm \
    libpng-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    freetype-dev \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    postgresql-dev \
    git \
  && docker-php-ext-configure gd --with-jpeg --with-freetype --with-webp \
  && docker-php-ext-install -j$(nproc) gd intl pdo_pgsql zip bcmath mbstring exif

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . /app

RUN composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader \
 && npm ci \
 && npm run build \
 && rm -rf node_modules \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && chmod -R ug+w storage bootstrap/cache

EXPOSE 8000

CMD php artisan config:cache \
 && php artisan route:cache \
 && php artisan view:cache \
 && php artisan migrate --force \
 && php artisan db:seed --force --class=Database\\Seeders\\DatabaseSeeder \
 && php -S 0.0.0.0:8000 -t public
