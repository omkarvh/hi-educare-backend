#!/usr/bin/env bash
set -e

cd /var/www/html

# .env is mounted at runtime (never baked into the image). Fail fast if missing.
if [ ! -f .env ]; then
    echo "FATAL: /var/www/html/.env not found. Mount your production .env." >&2
    exit 1
fi

# Ownership for writable dirs (volumes may reset it)
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# --- Wait for the database to accept connections ---
# Read host/port from .env with sed (NOT parse_ini_file — it chokes on Laravel
# .env values like ${APP_NAME} and special chars). Then a plain TCP check:
# the official MySQL image only opens its TCP port AFTER first-run import
# finishes, so an open port is a reliable "ready" signal.
DB_HOST=$(sed -n 's/^DB_HOST=//p' .env | tr -d '"'"'"' | head -1)
DB_PORT=$(sed -n 's/^DB_PORT=//p' .env | tr -d '"'"'"' | head -1)
DB_HOST=${DB_HOST:-db}
DB_PORT=${DB_PORT:-3306}
echo "Waiting for database at ${DB_HOST}:${DB_PORT}..."
until (exec 3<>"/dev/tcp/${DB_HOST}/${DB_PORT}") 2>/dev/null; do
    sleep 2
done
exec 3>&- 3<&- 2>/dev/null || true
echo "Database is up."

# Web container does one-time app prep; scheduler/queue just wait for DB.
if [ "${CONTAINER_ROLE:-web}" = "web" ]; then
    php artisan storage:link || true

    # Optional: run migrations (default OFF — fresh installs import the .sql dump).
    # Set RUN_MIGRATIONS=true when applying a vendor update that ships migrations.
    if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
        php artisan migrate --force
    fi

    # Cache config/routes/views for production performance.
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    echo "App prep complete."
fi

exec "$@"
