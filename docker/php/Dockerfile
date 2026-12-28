# syntax=docker/dockerfile:1

FROM composer:2.11.3 AS composer

FROM php:8.5.13-fpm-trixie

ARG APP_UID=1000
ARG APP_GID=1000

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_HOME=/home/laravel/.composer \
    COMPOSER_MEMORY_LIMIT=-1

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        $PHPIZE_DEPS \
        git \
        unzip \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        librabbitmq-dev \
        libssl-dev \
        libwebp-dev \
        libxml2-dev \
        libzip-dev \
        supervisor \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        gd \
        intl \
        mysqli \
        pcntl \
        pdo_mysql \
        soap \
        sockets \
        zip \
    && pecl install redis-6.3.0 \
    && pecl install amqp-2.2.0 \
    && docker-php-ext-enable redis amqp \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

RUN groupadd --gid "${APP_GID}" laravel \
    && useradd --uid "${APP_UID}" --gid laravel --create-home --shell /bin/bash laravel \
    && mkdir -p /var/www/html /home/laravel/.composer \
    && chown -R laravel:laravel /var/www/html /home/laravel

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-laravel.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/php/entrypoint.sh /usr/local/bin/laravel-entrypoint
COPY docker/php/supervisord.conf /etc/supervisord.conf

RUN chmod +x /usr/local/bin/laravel-entrypoint

USER laravel

WORKDIR /var/www/html

EXPOSE 9000

ENTRYPOINT ["laravel-entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
