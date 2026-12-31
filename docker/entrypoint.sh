#!/bin/sh
set -e

cd /var/www/html

# Ensure writable directories for runtime volumes
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

if [ "${SKIP_BOOT_TASKS:-false}" != "true" ]; then
    # Run database migrations when enabled
    if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
        echo "Running migrations..."
        php artisan migrate --force
        echo "Seeding amenities..."
        php artisan db:seed --class=AmenitySeeder --force
    fi

    # Rebuild Laravel & Filament caches for production performance
    if [ "${RUN_CACHE:-true}" = "true" ]; then
        echo "Caching configuration, routes, and views..."
        php artisan config:cache
        php artisan route:cache
        php artisan view:cache
    fi
fi

exec "$@"
