# syntax=docker/dockerfile:1
#
# FleetDesk on Render (or any Docker host).
# Stage 1: PHP dependencies for production
# Stage 2: build the React/Vite frontend (needs PHP too: the Wayfinder plugin runs artisan)
# Stage 3: small runtime image: Apache + PHP

############################ 1. Composer (production) ############################
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts --ignore-platform-reqs

############################ 2. Frontend build ############################
FROM php:8.4-cli AS frontend
RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip curl ca-certificates \
 && curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
 && apt-get install -y --no-install-recommends nodejs \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
# Full install (with dev packages) so artisan can boot and generate the Wayfinder route helpers.
RUN composer install --no-interaction --prefer-dist --no-scripts --ignore-platform-reqs \
 && cp -n .env.example .env \
 && sed -i 's/^APP_NAME=.*/APP_NAME=FleetDesk/' .env \
 && php artisan key:generate --force \
 && php artisan package:discover --ansi
RUN npm install && npm run build

############################ 3. Runtime ############################
FROM php:8.4-apache AS app

RUN apt-get update \
 && apt-get install -y --no-install-recommends libzip-dev libicu-dev libpq-dev libpng-dev libjpeg-dev libfreetype6-dev unzip \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql bcmath intl zip gd opcache \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

# Serve /public and honour Laravel's .htaccess
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
 && sed -ri -e 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && echo "ServerName localhost" >> /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY --from=vendor /app/ ./
COPY --from=frontend /app/public/build ./public/build

RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && php artisan package:discover --ansi \
 && chown -R www-data:www-data storage bootstrap/cache \
 && chmod -R ug+rwX storage bootstrap/cache

# Production defaults (override in the host's environment settings).
# SSR stays off: there is no Node server at runtime, and trying to reach one makes every page slow.
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    INERTIA_SSR_ENABLED=false

COPY docker/start.sh /usr/local/bin/start
RUN sed -i 's/\r$//' /usr/local/bin/start && chmod +x /usr/local/bin/start

EXPOSE 10000
CMD ["start"]
