# syntax=docker/dockerfile:1

# --- Etapa 1: dependencias Composer (sin dev, PHP 8.4 igual que runtime) ---
FROM php:8.4-cli-alpine AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apk add --no-cache unzip git
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --no-plugins \
    --prefer-dist \
    --optimize-autoloader

# --- Etapa 2: build de assets Vite (Vue 3 + PrimeVue 4 + Tailwind) ---
FROM node:22-alpine AS assets
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
# Ziggy se importa desde vendor/tightenco/ziggy en resources/js/app.js
COPY --from=vendor /app/vendor/tightenco/ziggy ./vendor/tightenco/ziggy
RUN npm run build

# --- Etapa 3: runtime PHP-FPM 8.4 (no-root) ---
FROM php:8.4-fpm-alpine AS runtime

RUN apk add --no-cache \
      tzdata \
      sqlite-libs \
      curl \
    && apk add --no-cache --virtual .build-deps \
      sqlite-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_sqlite opcache \
    && apk del .build-deps

ENV TZ=America/Asuncion

WORKDIR /var/www/html

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
COPY --from=assets --chown=www-data:www-data /app/public/build /opt/odonto-public-build
COPY --chown=www-data:www-data docker/entrypoint.sh /usr/local/bin/odonto-entrypoint.sh
RUN chmod +x /usr/local/bin/odonto-entrypoint.sh \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache database \
    && rm -f bootstrap/cache/*.php \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache database public/build /opt/odonto-public-build

USER www-data
EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/odonto-entrypoint.sh"]
CMD ["php-fpm", "-F"]
