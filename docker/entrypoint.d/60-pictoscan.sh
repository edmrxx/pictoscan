#!/bin/sh
# Inventory (pictoscan) start-up script.
#
# The base image (serversideup/php) runs every /etc/entrypoint.d/*.sh file
# before it starts nginx and php-fpm. This file runs as www-data.
# It is safe to run on every start.
#
# 1. Make the storage folders (a new volume on storage/app is empty).
# 2. Make the Laravel caches (the env values are known only now).
# 3. Run "migrate --force" only when AUTO_MIGRATE=true. Never db:seed.

# The base entrypoint uses "set -e". Commands that may fail end with
# "|| true", so the script can show a clear error message itself.

script_name="pictoscan"
app_dir="${APP_BASE_DIR:-/var/www/html}"

cd "$app_dir" || exit 1

############################################################################
# 1. Folders
############################################################################
for dir in \
    storage/app/private \
    storage/app/private/invoice-scans \
    storage/app/private/business-logos \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
do
    mkdir -p "$dir" 2>/dev/null || true
    chmod u+rwx "$dir" 2>/dev/null || true

    if [ ! -w "$dir" ]; then
        echo "❌ $script_name: $app_dir/$dir is not writable by $(id -un) (uid $(id -u))." >&2
        echo "   Use a Coolify VOLUME on /var/www/html/storage/app, not a directory (bind) mount," >&2
        echo "   or make the folder owned by uid 33 on the server." >&2
        exit 1
    fi
done

############################################################################
# 2. Laravel caches
############################################################################
cache_failed=false

for cmd in config:cache route:cache view:cache event:cache; do
    if ! php artisan "$cmd" --no-interaction; then
        echo "❌ $script_name: \"php artisan $cmd\" failed. See the error above." >&2
        cache_failed=true
    fi
done

if [ "$cache_failed" = "true" ]; then
    # Remove part-made caches. The app still runs without them (slower).
    php artisan optimize:clear --no-interaction >/dev/null 2>&1 || true
    echo "⚠️  $script_name: The app runs WITHOUT Laravel caches. Fix the error above, then deploy again." >&2
fi

############################################################################
# 3. Migrations (only when AUTO_MIGRATE=true)
############################################################################
if [ "${AUTO_MIGRATE:-false}" = "true" ]; then
    echo "🚀 $script_name: AUTO_MIGRATE=true, running \"php artisan migrate --force\"..."

    if ! php artisan migrate --force --no-interaction; then
        echo "❌ $script_name: Migration failed. The container stops so the old version keeps running." >&2
        exit 1
    fi
else
    echo "ℹ️  $script_name: AUTO_MIGRATE is not true. Migrations were not run."
fi

exit 0
