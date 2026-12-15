#!/usr/bin/env bash
# Langkah rutin saat memperbarui aplikasi di server (jalankan dari root proyek).
set -euo pipefail
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
# Pertama kali saja (membuat akun Admin dari SEED_ADMIN_* di .env):
#   php artisan db:seed --force
