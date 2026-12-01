# syntax=docker/dockerfile:1

# ─────────────────────────────────────────────────────────────
# Stage 1 — Build aset frontend (Vite + Tailwind)
# ─────────────────────────────────────────────────────────────
FROM node:20-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json* ./
RUN npm install

COPY resources ./resources
# Sertakan konfigurasi Tailwind & PostCSS, kalau tidak CSS yang dihasilkan kosong.
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY public ./public
RUN npm run build

# ─────────────────────────────────────────────────────────────
# Stage 2 — Dependensi PHP (tanpa dev)
# ─────────────────────────────────────────────────────────────
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# ─────────────────────────────────────────────────────────────
# Stage 3 — Runtime: PHP-FPM + nginx + supervisor
# ─────────────────────────────────────────────────────────────
FROM php:8.3-fpm-alpine AS runtime

# Ekstensi PHP yang dibutuhkan (pdo_mysql, gd untuk dompdf/webp, dll).
COPY --from=mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions \
    pdo_mysql \
    gd \
    zip \
    bcmath \
    intl \
    opcache \
    pcntl

RUN apk add --no-cache nginx supervisor

WORKDIR /var/www/html

# Kode aplikasi
COPY . .

# Dependensi & aset hasil build dari stage sebelumnya
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

# Konfigurasi runtime
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

# Hak akses direktori yang perlu ditulis Laravel dan nginx (upload temp body)
RUN mkdir -p /var/lib/nginx/tmp/client_body /var/lib/nginx/tmp/proxy /var/lib/nginx/tmp/fastcgi \
    && chown -R www-data:www-data storage bootstrap/cache /var/lib/nginx /var/log/nginx \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=40s --retries=3 \
    CMD wget -qO- http://127.0.0.1/up > /dev/null 2>&1 || exit 1

ENTRYPOINT ["entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
