# PHP: код монтируется через volume, образ только с runtime и расширениями
FROM php:8.2-fpm-alpine

RUN apk add --no-cache \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    && docker-php-ext-install -j$(nproc) \
    intl \
    pdo_mysql \
    zip \
    opcache

# Опционально: composer в образе для production
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Код будет примонтирован через volume
EXPOSE 9000

CMD ["php-fpm"]
