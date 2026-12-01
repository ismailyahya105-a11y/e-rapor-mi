#!/bin/sh
set -e

mkdir -p \
    /tmp/storage/bootstrap \
    /tmp/storage/framework/views \
    /tmp/storage/framework/cache/data \
    /tmp/storage/framework/sessions \
    /tmp/storage/logs \
    /tmp/storage/app/private \
    /tmp/storage/app/public

if [ -n "${APP_KEY:-}" ]; then
    php /app/artisan config:cache --no-interaction || true
fi

exec frankenphp run --config /etc/caddy/Caddyfile
