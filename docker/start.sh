#!/usr/bin/env bash
set -e

PORT="${PORT:-7860}"

# Reconfigure Apache port safely without requiring root directory write permissions
if [ "${PORT}" != "7860" ]; then
    sed -r "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf > /tmp/ports.conf && cat /tmp/ports.conf > /etc/apache2/ports.conf
    sed -r "s/:[0-9]+>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf > /tmp/000-default.conf && cat /tmp/000-default.conf > /etc/apache2/sites-available/000-default.conf
fi

# Production defaults (so zero manual environment variables are required on Hugging Face Spaces)
export APP_NAME="${APP_NAME:-Sehatin}"
export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export DB_CONNECTION="${DB_CONNECTION:-sqlite}"
export SESSION_DRIVER="${SESSION_DRIVER:-database}"
export CACHE_STORE="${CACHE_STORE:-database}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"

# Allow HTTPS login & CSRF cookies both directly on *.hf.space and inside HF iframe
if [ -n "${SPACE_ID:-}" ]; then
    export SESSION_SECURE_COOKIE="${SESSION_SECURE_COOKIE:-true}"
    export SESSION_SAME_SITE="${SESSION_SAME_SITE:-none}"
    export SESSION_PARTITIONED_COOKIE="${SESSION_PARTITIONED_COOKIE:-true}"
fi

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

# Optimize caches (bakes resolved env vars including APP_KEY into bootstrap/cache/config.php)
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
