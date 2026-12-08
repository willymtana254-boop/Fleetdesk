#!/bin/sh
set -e

# Render tells us which port to listen on.
PORT="${PORT:-10000}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Caches are built here, at start-up, because only now do we have the real environment variables.
php artisan storage:link --force || true
php artisan config:cache
php artisan view:cache

# Create / update the database tables, then make sure a first manager exists.
php artisan migrate --force
php artisan fleet:ensure-admin || true

exec apache2-foreground
