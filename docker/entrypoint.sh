#!/bin/sh
set -eu
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
if [ -z "${ADMIN_LOCK_KEY:-}" ]; then
    if [ ! -s storage/app/.admin-lock-key ]; then
        (umask 077; php -r 'echo bin2hex(random_bytes(32));' > storage/app/.admin-lock-key)
    fi
    export ADMIN_LOCK_KEY="$(cat storage/app/.admin-lock-key)"
fi
chown -R www-data:www-data storage bootstrap/cache
php artisan migrate --force
if [ "${SEED_SAMPLE_DATA:-false}" = "true" ]; then
    php artisan db:seed --force
fi
if [ ! -e public/storage ]; then
    php artisan storage:link
fi
exec "$@"
