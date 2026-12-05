# PHP for ArgusCMS: PHP-FPM with the extensions the site needs, nothing else. nginx (dev/nginx.conf) stands in front.
FROM php:8.4-fpm
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev libgmp-dev libicu-dev unzip git \
    && docker-php-ext-install pdo_mysql bcmath zip gmp intl opcache \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/argus.ini
WORKDIR /app
