# syntax=docker/dockerfile:1.7

FROM composer:2 AS composer_binary

FROM php:8.3-cli-bookworm AS vendor
WORKDIR /app

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd zip \
    && php -r 'if (!extension_loaded("gd")) { fwrite(STDERR, "The GD extension was not loaded.\n"); exit(1); }' \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer_binary /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock* ./

RUN composer clear-cache \
    && rm -rf vendor \
    && if [ -f composer.lock ]; then \
        composer install \
            --no-dev \
            --prefer-dist \
            --no-interaction \
            --no-progress \
            --no-scripts \
            --optimize-autoloader; \
    else \
        composer update \
            --no-dev \
            --prefer-dist \
            --no-interaction \
            --no-progress \
            --no-scripts \
            --optimize-autoloader; \
    fi \
    && composer check-platform-reqs --no-dev \
    && test -f vendor/nesbot/carbon/src/Carbon/Traits/Boundaries.php \
    && php -r 'require "vendor/autoload.php"; if (!trait_exists("Carbon\\Traits\\Boundaries")) { fwrite(STDERR, "Carbon Boundaries trait is missing.\n"); exit(1); }'

FROM node:22-bookworm-slim AS frontend
WORKDIR /app

COPY package.json package-lock.json* ./
RUN if [ -f package-lock.json ]; then npm ci; else npm install; fi

COPY resources ./resources
COPY public ./public
COPY vite.config.ts tsconfig.json ./
RUN npm run build

FROM php:8.3-fpm-bookworm AS runtime
ARG APP_UID=1000
ARG APP_GID=1000

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl \
        git \
        unzip \
        libcurl4-openssl-dev \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        libsqlite3-dev \
        libzip-dev \
        libreoffice-writer \
        fonts-dejavu-core \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        curl \
        gd \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_pgsql \
        pdo_sqlite \
        zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && dpkg -V libpng16-16 \
    && php -r 'if (!extension_loaded("gd")) { fwrite(STDERR, "The GD extension was not loaded in runtime.\n"); exit(1); }' \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

RUN groupmod -o -g "${APP_GID}" www-data \
    && usermod -o -u "${APP_UID}" -g www-data www-data

WORKDIR /var/www/html

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=frontend --chown=www-data:www-data /app/public/build ./public/build
COPY docker/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint

RUN php -r 'require "/var/www/html/vendor/autoload.php"; if (!trait_exists("Carbon\\Traits\\Boundaries")) { fwrite(STDERR, "Carbon installation is incomplete.\n"); exit(1); }' \
    && chmod +x /usr/local/bin/app-entrypoint \
    && mkdir -p \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        storage/app/public \
        storage/app/private \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data
ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm", "-F"]

FROM nginx:1.27-alpine AS webserver
WORKDIR /var/www/html

COPY public ./public
COPY --from=frontend /app/public/build ./public/build
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf

RUN mkdir -p /var/www/html/storage/app/public
