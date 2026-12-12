FROM node:24-alpine AS frontend
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

FROM composer:2 AS dependencies
WORKDIR /app
COPY . .
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader

FROM php:8.4-fpm-alpine AS app
RUN apk add --no-cache icu-libs libpq libzip \
    && apk add --no-cache --virtual .build-deps icu-dev libpq-dev libzip-dev linux-headers $PHPIZE_DEPS \
    && docker-php-ext-install bcmath intl opcache pcntl pdo_pgsql zip \
    && apk del .build-deps
WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --from=dependencies --chown=www-data:www-data /app/vendor ./vendor
COPY --from=frontend --chown=www-data:www-data /build/public/build ./public/build
COPY deploy/php.ini /usr/local/etc/php/conf.d/production.ini
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
EXPOSE 9000
CMD ["php-fpm"]

FROM caddy:2-alpine AS web
WORKDIR /srv
COPY --from=app /var/www/html/public ./public
COPY deploy/Caddyfile /etc/caddy/Caddyfile
EXPOSE 80 443

