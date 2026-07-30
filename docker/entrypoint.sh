#!/usr/bin/env sh
set -eu
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/public storage/app/private/contracts storage/app/private/contract-templates bootstrap/cache
if [ ! -L public/storage ]; then php artisan storage:link >/dev/null 2>&1 || true; fi
php artisan package:discover --ansi >/dev/null 2>&1 || true
exec "$@"
