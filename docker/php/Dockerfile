# PHP: код монтируется через volume, образ только с runtime и расширениями
FROM php:8.2-fpm-alpine

ARG UID=1000
ARG GID=1000

# Alpine Linux использует addgroup/adduser вместо groupadd/useradd
# Удаляем существующего пользователя www-data если есть и создаем заново с нужными UID/GID
RUN deluser www-data 2>/dev/null || true && \
    addgroup -g ${GID} www-data && \
    adduser -u ${UID} -G www-data -s /bin/sh -D www-data

# Установка необходимых пакетов
RUN apk add --no-cache \
    nano \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    git \
    && docker-php-ext-install -j$(nproc) \
    intl \
    pdo_mysql \
    zip \
    opcache

# Опционально: composer в образе для production
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY zz-fpm-env.conf /usr/local/etc/php-fpm.d/zz-docker-env.conf

WORKDIR /var/www/html

USER www-data

# Контекст образа (docker/php); приложение в рантайме монтируется из compose
COPY --chown=www-data:www-data . /var/www/html

EXPOSE 9000

CMD ["php-fpm"]