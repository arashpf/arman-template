# syntax=docker/dockerfile:1
# آرمان v7 — تصویر production چندمرحله‌ای: vendor + asset جدا، runtime سبک و non-root.
# راهنمای کامل: docs/deployment-v7-fa.md — هیچ سکرتی داخل تصویر نیست؛ همه از env می‌آید.

# ---------- مرحله ۱: وابستگی‌های PHP ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-progress

# ---------- مرحله ۲: ساخت asset فرانت (Tailwind/Vite) ----------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json vite.config.js ./
RUN npm ci --no-audit --no-fund
COPY resources ./resources
COPY public ./public
RUN npm run build

# ---------- مرحله ۳: runtime PHP-FPM ----------
FROM php:8.3-fpm-alpine AS runtime
RUN apk add --no-cache nginx curl icu-libs libzip oniguruma \
    && apk add --no-cache --virtual .build-deps icu-dev libzip-dev oniguruma-dev $PHPIZE_DEPS \
    && docker-php-ext-install pdo_mysql bcmath intl zip opcache pcntl \
    && pecl install redis && docker-php-ext-enable redis \
    && apk del .build-deps \
    && rm -rf /tmp/pear
# تنظیمات امن PHP/OPcache
RUN { \
      echo 'expose_php=Off'; \
      echo 'display_errors=Off'; \
      echo 'log_errors=On'; \
      echo 'upload_max_filesize=32M'; \
      echo 'post_max_size=32M'; \
      echo 'memory_limit=512M'; \
      echo 'opcache.enable=1'; \
      echo 'opcache.validate_timestamps=0'; \
      echo 'opcache.max_accelerated_files=20000'; \
    } > /usr/local/etc/php/conf.d/arman.ini

WORKDIR /var/www/html
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
# مالکیت فقط پوشه‌های نوشتنی؛ کد read-only برای کاربر www-data می‌ماند
RUN mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views \
      storage/logs storage/app/public bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache \
    && rm -f .env

# entrypoint: کش کانفیگ/روت/ویو در شروع (نه در build، چون env آنجا نیست)
RUN printf '%s\n' '#!/bin/sh' 'set -e' \
      'php artisan storage:link --force 2>/dev/null || true' \
      'if [ "$ARMAN_RUN_MIGRATIONS" = "true" ]; then php artisan migrate --force; fi' \
      'php artisan config:cache && php artisan route:cache && php artisan view:cache' \
      'exec "$@"' > /usr/local/bin/arman-entrypoint \
    && chmod +x /usr/local/bin/arman-entrypoint

USER www-data
EXPOSE 9000
HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
  CMD php -r 'exit(@fsockopen("127.0.0.1",9000) ? 0 : 1);'
ENTRYPOINT ["arman-entrypoint"]
CMD ["php-fpm"]
