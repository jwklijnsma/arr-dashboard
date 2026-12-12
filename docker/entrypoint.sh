#!/bin/sh
# Prepares /data (app key, SQLite database, migrations, configured instances), then runs the server.
set -eu
cd /app

if [ -z "${APP_KEY:-}" ]; then
  if [ ! -s /data/app.key ]; then
    umask 077
    php -r 'echo "base64:".base64_encode(random_bytes(32));' > /data/app.key
    echo "arr-dashboard: new app key in /data/app.key (keep it: it decrypts the stored API keys)"
  fi
  APP_KEY="$(cat /data/app.key)"
  export APP_KEY
fi

[ -f "${DB_DATABASE:-/data/database.sqlite}" ] || : > "${DB_DATABASE:-/data/database.sqlite}"
php artisan migrate --force --no-interaction
php artisan arr:sync-instances --no-interaction
php artisan view:cache --no-interaction >/dev/null
php artisan route:cache --no-interaction >/dev/null

exec "$@"
