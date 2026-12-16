#!/bin/sh
set -e

cd /var/www/html

echo "[entrypoint] Ensuring permissions on storage and cache..."
chown -R www-data:www-data storage bootstrap/cache

echo "[entrypoint] Discovering Laravel packages..."
php artisan package:discover --ansi || true

echo "[entrypoint] Running database migrations..."
php artisan migrate --force

if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    echo "[entrypoint] Seeding demo data (idempotent)..."
    php artisan db:seed --force
fi

echo "[entrypoint] Optimizing Laravel caches for production..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link || true

echo "[entrypoint] Starting PHP-FPM + Nginx via Supervisor..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
