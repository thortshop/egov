ARG PHP_VERSION=8.4

FROM node:22-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM php:${PHP_VERSION}-fpm-bookworm AS app
WORKDIR /var/www/html

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev libpq-dev libsqlite3-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" mbstring opcache pdo_pgsql pdo_sqlite zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY . .
COPY --from=frontend /app/public/build ./public/build

RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts \
    && php artisan package:discover --ansi \
    && mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/testing storage/framework/views storage/logs bootstrap/cache database/data \
    && touch database/data/database.sqlite \
    && chown -R www-data:www-data storage bootstrap/cache database/data \
    && chmod -R ug+rwX storage bootstrap/cache database/data \
    && sed -i -E 's|^;?[[:space:]]*pid[[:space:]]*=.*|pid = /tmp/php-fpm.pid|' /usr/local/etc/php-fpm.conf

USER www-data
EXPOSE 9000
CMD ["php-fpm", "-F"]

FROM nginxinc/nginx-unprivileged:alpine AS web
COPY --from=app /var/www/html/public /var/www/html/public
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
EXPOSE 8080
