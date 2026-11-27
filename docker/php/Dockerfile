FROM php:8.3-fpm-alpine

RUN apk add --no-cache icu-libs libpq libzip fcgi \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev postgresql-dev libzip-dev linux-headers \
    && docker-php-ext-install -j"$(nproc)" intl pdo_pgsql pcntl opcache zip \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-www.conf

WORKDIR /var/www/html

# Install dependencies first so code changes don't bust the vendor layer.
COPY composer.json composer.lock ./
ARG COMPOSER_NO_DEV=0
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist \
    $( [ "$COMPOSER_NO_DEV" = "1" ] && echo --no-dev )

COPY . .
RUN cp -n .env.example .env \
    && composer dump-autoload --optimize \
    && php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data
