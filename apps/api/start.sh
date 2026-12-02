#!/bin/sh
set -e

if [ ! -f /var/www/api/vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

if [ ! -f /var/www/api/.env ] && [ -f /var/www/api/.env.example ]; then
    cp /var/www/api/.env.example /var/www/api/.env
fi

chmod -R 777 /var/www/api/storage /var/www/api/bootstrap/cache || true

exec "$@"
