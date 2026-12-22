#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Configure Apache to listen on dynamic platform PORT (Render / Railway / Cloud Run)
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure SQLite database file and public storage folders exist
mkdir -p /var/www/html/database /var/www/html/storage/app/public/programs
touch /var/www/html/database/database.sqlite

# Ensure APP_KEY is always a valid 32-byte Laravel AES-256-CBC key
if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
elif [[ "${APP_KEY}" != base64:* ]] && [ "${#APP_KEY}" -ne 32 ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
fi

# Link public storage, run migrations & idempotent seeders
php artisan storage:link --force || true
php artisan migrate --force
php artisan db:seed --force

# Optimize caches for fast production responses
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database

exec apache2-foreground
