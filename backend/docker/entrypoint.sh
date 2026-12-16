#!/bin/sh
set -e

cd /var/www

# Laravel requires .env to exist even if all values come from Docker env vars
touch .env

# In production (k8s/deployment.yaml) secrets are mounted as files under
# /run/secrets/<name>; export them under the env var Laravel reads. No-op locally.
load_secret() {
  if [ -f "/run/secrets/$2" ]; then
    export "$1=$(cat "/run/secrets/$2")"
  fi
}
load_secret APP_KEY     app_key
load_secret DB_PASSWORD db_password

# storage/ is a volume in production; a fresh one is empty, so recreate the
# directories Laravel writes to (the image's copies are hidden by the mount).
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
  storage/framework/views storage/logs
chown -R www-data:www-data storage

# Run composer post-install scripts (package:discover etc.)
composer run-script post-autoload-dump 2>/dev/null || true

# Run migrations. A remote DB (production MySQL) may be briefly unreachable while
# the container starts, so retry for ~1 minute before giving up (Kubernetes restarts us).
i=0
until php artisan migrate --force --no-interaction; do
  i=$((i + 1))
  if [ "$i" -ge 30 ]; then
    echo "ERROR: migrations failed after $i attempts" >&2
    exit 1
  fi
  echo "Database not ready — retrying migrations ($i/30)..."
  sleep 2
done

# Symlink public/storage -> storage/app/public so uploaded media (CMS images)
# is web-accessible at /storage/...
php artisan storage:link --force --no-interaction 2>/dev/null || true

# Generate Passport keys into /var/www/passport-keys (configured via AppServiceProvider)
# only when missing: in production that directory is a volume, so keeping the keys
# means a redeploy doesn't invalidate every issued token.
if [ ! -f passport-keys/oauth-private.key ] || [ ! -f passport-keys/oauth-public.key ]; then
  php artisan passport:keys --force --no-interaction 2>/dev/null || true
fi
# Keys are written as root here, but php-fpm runs as www-data — hand them over so
# the worker can read the private key (kept at 600, which oauth2-server accepts).
chown -R www-data:www-data /var/www/passport-keys

# Ensure a personal access client exists — login's createToken() needs one, and the
# DB starts without it. Guarded so container restarts don't pile up duplicate clients.
CLIENTS="$(php artisan tinker --execute='echo \Laravel\Passport\Client::count();' 2>/dev/null | tr -cd '0-9')"
if [ -z "$CLIENTS" ] || [ "$CLIENTS" = "0" ]; then
  php artisan passport:client --personal --no-interaction --name="Personal Access Client" 2>/dev/null || true
fi

# Cache config and routes for performance
php artisan config:cache --no-interaction 2>/dev/null || true
php artisan route:cache --no-interaction 2>/dev/null || true

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
