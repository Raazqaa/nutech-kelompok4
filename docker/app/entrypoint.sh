#!/bin/sh
set -eu

# Load auto-generated local secrets only when env vars were not injected externally (e.g. via Ansible Vault)
if [ -z "${DB_PASSWORD:-}" ] && [ -s /run/secrets-init/db_password ]; then
    DB_PASSWORD="$(cat /run/secrets-init/db_password)"
    export DB_PASSWORD
fi

if [ -z "${APP_KEY:-}" ] && [ -s /run/secrets-init/app_key ]; then
    APP_KEY="$(cat /run/secrets-init/app_key)"
    export APP_KEY
fi

# Sync public assets (including compiled Vite build) into shared volume for Nginx
if [ "${SYNC_PUBLIC_ASSETS:-true}" = "true" ] && [ -d /var/www/public-dist ] && [ -d /var/www/public-shared ]; then
    rm -rf /var/www/public-shared/*
    cp -a /var/www/public-dist/. /var/www/public-shared/
fi

# Ensure runtime directories are writable by www-data
mkdir -p \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Wait for PostgreSQL when requested
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "[entrypoint] Menunggu database siap..."
    ATTEMPTS=0
    until php -r '
        $host = getenv("DB_HOST") ?: "db";
        $port = getenv("DB_PORT") ?: "5432";
        $db   = getenv("DB_DATABASE") ?: "lelangsisa";
        $user = getenv("DB_USERNAME") ?: "lelangsisa";
        $pass = getenv("DB_PASSWORD") ?: "";
        try {
            new PDO("pgsql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    '; do
        ATTEMPTS=$((ATTEMPTS + 1))
        if [ "$ATTEMPTS" -ge 30 ]; then
            echo "[entrypoint] Database tidak siap setelah 30 percobaan." >&2
            exit 1
        fi
        sleep 2
    done

    echo "[entrypoint] Menjalankan migrasi dan cache config/route/view..."
    php artisan migrate --force --no-interaction
    if [ "${RUN_SEEDER:-false}" = "true" ]; then
        php artisan db:seed --force --no-interaction
    fi
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
else
    # Scheduler container still refreshes config cache so it picks up injected env vars
    php artisan config:cache >/dev/null 2>&1 || true
    chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
fi

exec "$@"
