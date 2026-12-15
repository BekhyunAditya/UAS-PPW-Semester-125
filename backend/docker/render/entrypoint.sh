#!/usr/bin/env sh
set -eu

# Render injects $PORT dynamically; default to 8080 locally
export PORT="${PORT:-8080}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf || true
if ! grep -q "Listen ${PORT}" /etc/apache2/ports.conf; then
    echo "Listen ${PORT}" > /etc/apache2/ports.conf
fi

# Optional: write Aiven CA certificate from base64 env var if no CA file path is provided
if [ -n "${DB_SSL_CA_BASE64:-}" ] && [ -z "${MYSQL_ATTR_SSL_CA:-}" ]; then
    echo "${DB_SSL_CA_BASE64}" | base64 -d > /tmp/aiven-ca.pem
    export MYSQL_ATTR_SSL_CA=/tmp/aiven-ca.pem
fi

# Ensure storage symlink exists (for local/public fallback)
php artisan storage:link --no-interaction || true

# Run database migrations automatically on deploy
php artisan migrate --force --no-interaction

# Optional one-time seeding toggle (set RUN_DB_SEED=true on initial deploy, then remove)
if [ "${RUN_DB_SEED:-false}" = "true" ]; then
    php artisan db:seed --force --no-interaction
fi

# Refresh production caches
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction

exec apache2-foreground
