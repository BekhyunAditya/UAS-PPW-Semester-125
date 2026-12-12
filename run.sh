#!/usr/bin/env bash
set -e
cd "$(dirname "$0")"
echo "Menjalankan Kleanly di http://localhost:8000 ..."
exec php -S localhost:8000 -t public
