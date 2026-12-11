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
  php artisan migrate --force --no-interaction
  if [ "${SEED_DEMO_DATA:-false}" = "true" ] && [ "$(php artisan tinker --execute='echo App\Models\Tenant::query()->count();')" = "0" ]; then
    php artisan db:seed --force --no-interaction
  fi
fi

php artisan config:cache
php artisan route:cache

exec "$@"
