FROM composer:2 AS composer
FROM php:8.3-fpm-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j2 gd pdo_mysql pcntl zip \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
RUN printf 'expose_php=Off\ndisplay_errors=Off\nlog_errors=On\nupload_max_filesize=32M\npost_max_size=36M\n' > /usr/local/etc/php/conf.d/gym-production.ini
WORKDIR /app/laravel_core
