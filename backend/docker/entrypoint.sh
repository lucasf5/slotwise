#!/bin/sh
set -eu

KEY_FILE=/var/lib/slotwise/app.key

if [ -z "${APP_KEY:-}" ]; then
  if [ ! -s "$KEY_FILE" ]; then
    php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$KEY_FILE"
  fi
  APP_KEY="$(cat "$KEY_FILE")"
  export APP_KEY
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  php docker/ensure-schema.php
  php artisan migrate --force --no-interaction
  if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    php artisan db:seed --force --no-interaction
  fi
fi

php artisan config:cache
php artisan route:cache

if [ "${RUN_EMBEDDED_WORKERS:-false}" = "true" ]; then
  (while true; do php artisan queue:work --sleep=3 --tries=5 --max-time=3600; sleep 1; done) &
  (while true; do php artisan schedule:work; sleep 1; done) &
fi

exec "$@"
