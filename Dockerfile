# Image produksi Helpdesk IT: FrankenPHP (PHP 8.4 + Caddy) dengan aset Vite yang sudah dibangun.
# Dipakai untuk demo online di Render (lihat render.yaml), tapi bisa juga untuk server sendiri.

# 1) Dependensi PHP tanpa paket pengembangan.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# Versi PHP dan ekstensi dicek nanti di image akhir (check-platform-reqs).
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
    --no-interaction --no-progress --ignore-platform-reqs

# 2) Aset frontend: Tailwind + Vite, termasuk font yang diunduh saat build.
FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY . .
# Tailwind juga membaca template paginasi bawaan Laravel di vendor.
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views \
    ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN npm run build

# 3) Aplikasi PHP.
FROM dunglas/frankenphp:1-php8.4

RUN install-php-extensions intl opcache zip \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-helpdesk.ini"
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_NAME="Helpdesk IT" \
    APP_LOCALE=id \
    APP_FAKER_LOCALE=id_ID \
    APP_TIMEZONE=Asia/Jakarta \
    DB_CONNECTION=sqlite \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync \
    MAIL_MAILER=log \
    MAIL_FROM_ADDRESS=helpdesk@example.com \
    LOG_CHANNEL=stderr \
    LOG_LEVEL=info

COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build

# Data demo diisi sekali di sini; saat server menyala, demo:reset cukup memulihkan salinannya.
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
        storage/logs bootstrap/cache \
    && composer check-platform-reqs --no-dev \
    && composer dump-autoload --optimize --no-dev --no-interaction \
    && APP_DEMO=true php artisan demo:snapshot \
    && php artisan route:cache \
    && php artisan view:cache \
    && php artisan event:cache \
    && chmod +x docker/start.sh

EXPOSE 8080

CMD ["/app/docker/start.sh"]
