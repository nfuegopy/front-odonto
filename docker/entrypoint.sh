#!/bin/sh
set -eu

mkdir -p storage/framework/cache/data \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs \
         bootstrap/cache \
         database

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ -n "${DB_DATABASE:-}" ]; then
    mkdir -p "$(dirname "$DB_DATABASE")"
    if [ ! -f "$DB_DATABASE" ]; then
        touch "$DB_DATABASE"
    fi
fi

# Sincroniza los assets compilados hacia el volumen compartido con Nginx.
if [ -d /opt/odonto-public-build ] && [ -d /var/www/html/public/build ]; then
    rm -rf /var/www/html/public/build/*
    cp -r /opt/odonto-public-build/. /var/www/html/public/build/
fi

# En laboratorio solo se asegura la tabla de sesiones/caché si no existe;
# no toca ninguna base MySQL clínica.
if [ "${APP_ENV:-production}" != "production" ] || [ "${RUN_LARAVEL_SQLITE_MIGRATIONS:-false}" = "true" ]; then
    if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
        php artisan migrate --force --no-interaction || true
    fi
fi

php artisan config:clear --no-interaction || true
php artisan view:clear --no-interaction || true

exec "$@"
