# ============================================================
# Stage 1: PHP Builder (Composer dependencies + autoloader)
# ============================================================
FROM composer:2.8 AS php-builder

WORKDIR /build

COPY app/composer.json app/composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

COPY app/ .
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && rm -rf tests coverage .env .env.* database/*.sqlite storage/logs/*.log \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts \
    && php artisan package:discover --ansi --no-interaction

# ============================================================
# Stage 2: Frontend Builder (Vite + Tailwind CSS v4)
# ============================================================
FROM node:22-alpine AS node-builder

WORKDIR /build

COPY app/package.json ./
COPY app/vite.config.js ./
COPY app/resources ./resources
RUN if [ -f package-lock.json ]; then npm ci --no-audit --no-fund; else npm install --no-audit --no-fund; fi \
    && npm run build

# ============================================================
# Stage 3: Production Runtime (Minimal Alpine, no build tools)
# ============================================================
# checkov:skip=CKV_DOCKER_3:Master php-fpm dan entrypoint butuh root, worker berjalan sebagai www-data
FROM php:8.3-fpm-alpine AS production

LABEL org.opencontainers.image.title="LelangSisa" \
      org.opencontainers.image.description="Marketplace lelang makanan sisa layak jual"

# Runtime libraries only (build deps installed as virtual package and purged)
RUN apk upgrade --no-cache \
    && apk add --no-cache \
        fcgi \
        libpq \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        postgresql-dev \
        linux-headers \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql opcache pcntl bcmath \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps \
    && rm -rf /tmp/pear /var/cache/apk/*

COPY docker/app/php.ini /usr/local/etc/php/conf.d/99-lelangsisa.ini
COPY docker/app/opcache.ini /usr/local/etc/php/conf.d/99-opcache.ini
COPY docker/app/entrypoint.sh /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html

# Copy runtime application files and compiled artifacts only (no tests/node_modules/composer)
COPY --from=php-builder --chown=www-data:www-data /build /var/www/html
COPY --from=node-builder --chown=www-data:www-data /build/public/build /var/www/html/public/build

# Strip CRLF in case built on Windows, prepare writable dirs & static public copy for Nginx
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && cp -a public /var/www/public-dist \
    && chown -R www-data:www-data storage bootstrap/cache /var/www/public-dist \
    && chmod -R ug+rwX storage bootstrap/cache \
    && rm -f /var/www/html/.env /var/www/html/.env.* \
             /var/www/html/composer.json /var/www/html/composer.lock \
             /var/www/html/package.json /var/www/html/vite.config.js \
             /var/www/html/.dockerignore \
    && printf '{"autoload":{"psr-4":{"App\\\\":"app/"}}}\n' > /var/www/html/composer.json \
    && chown www-data:www-data /var/www/html/composer.json

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_STDERR_FORMATTER=Monolog\\Formatter\\JsonFormatter

EXPOSE 9000

HEALTHCHECK --interval=30s --timeout=5s --start-period=25s --retries=3 \
    CMD REMOTE_ADDR=127.0.0.1 SCRIPT_NAME=/health SCRIPT_FILENAME=/var/www/html/public/index.php REQUEST_METHOD=GET REQUEST_URI=/health cgi-fcgi -bind -connect 127.0.0.1:9000 | grep -q '"status":"ok"' || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
