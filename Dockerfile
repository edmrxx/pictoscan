# syntax=docker/dockerfile:1
#
# Inventory (pictoscan) - production image for Coolify.
#
# One container: nginx + php-fpm (serversideup/php, fpm-nginx variant).
# - Listens on port 8080 (plain HTTP). Coolify's proxy (Traefik) gives HTTPS.
# - Runs as the non-root user www-data (uid 33).
# - Health check: GET /up
# - Env values come from Coolify at run time. No .env file is in the image.
# - Laravel caches are made at container start, not here
#   (see docker/entrypoint.d/60-pictoscan.sh).

ARG PHP_IMAGE=serversideup/php:8.4-fpm-nginx-v5.2.2
ARG NODE_IMAGE=node:22-alpine

############################################################################
# Base: PHP 8.4 + the extensions the app needs.
# gd (JPEG, PNG, WebP) and exif (photo rotation) are not in the base image.
############################################################################
FROM ${PHP_IMAGE} AS base

USER root
RUN install-php-extensions gd exif
USER www-data

############################################################################
# a. Composer: PHP packages only (no dev packages, no scripts).
############################################################################
FROM base AS vendor

WORKDIR /var/www/html

COPY --chown=www-data:www-data composer.json composer.lock ./

RUN --mount=type=cache,target=/tmp/composer-cache,uid=33,gid=33 \
    COMPOSER_CACHE_DIR=/tmp/composer-cache \
    composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --no-interaction \
        --no-progress \
        --prefer-dist

############################################################################
# b. Node: build the front end with Vite.
# The JS does not import from vendor/ (Ziggy comes from npm). Only app.css
# reads one vendor folder (@source, Laravel pagination views), so copy that.
############################################################################
FROM ${NODE_IMAGE} AS assets

WORKDIR /app

# Fixed at build time (import.meta.env). Set it as a Coolify build variable
# if the name is not "Inventory".
ARG VITE_APP_NAME=Inventory
ENV VITE_APP_NAME=${VITE_APP_NAME}

COPY package.json package-lock.json ./
RUN --mount=type=cache,target=/root/.npm npm ci --no-audit --no-fund

COPY --from=vendor /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views \
     ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build

############################################################################
# c. Final image.
############################################################################
FROM base AS app

WORKDIR /var/www/html

ENV PHP_OPCACHE_ENABLE=1 \
    # Scan limits (see README "Deploy on Coolify").
    # nginx fastcgi_read_timeout uses PHP_MAX_EXECUTION_TIME (180 s).
    # php-fpm max_execution_time (170 s) and request_terminate_timeout
    # (170 s) are set in docker/php/zz-pictoscan-fpm.conf.
    PHP_MAX_EXECUTION_TIME=180 \
    PHP_MEMORY_LIMIT=256M \
    PHP_UPLOAD_MAX_FILE_SIZE=12M \
    PHP_POST_MAX_SIZE=12M \
    NGINX_CLIENT_MAX_BODY_SIZE=12M \
    # Laravel reads the forwarded headers (trustProxies). nginx does not.
    TRUSTED_PROXY=off \
    HEALTHCHECK_PATH=/up \
    # Never use the base image Laravel automations (they run migrate and
    # storage:link). Our own start-up script runs instead.
    AUTORUN_ENABLED=false \
    SHOW_WELCOME_MESSAGE=false

USER root
COPY --chmod=644 docker/php/zz-pictoscan-fpm.conf /usr/local/etc/php-fpm.d/zz-pictoscan-fpm.conf
COPY --chmod=644 docker/nginx/security.conf /etc/nginx/server-opts.d/security.conf
COPY --chmod=755 docker/entrypoint.d/60-pictoscan.sh /etc/entrypoint.d/60-pictoscan.sh
USER www-data

# Layer order: vendor (changes only with composer.lock), then the code,
# then the built assets.
COPY --chown=www-data:www-data --from=vendor /var/www/html/vendor ./vendor
COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

# The storage folders must exist in the image with the owner www-data.
# A new empty Coolify volume on storage/app then gets the same owner.
RUN mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && composer dump-autoload --optimize --no-dev --no-scripts --no-interaction \
    && php artisan package:discover --ansi \
    && rm -rf /tmp/composer-cache

EXPOSE 8080

HEALTHCHECK --interval=10s --timeout=5s --start-period=60s --retries=3 \
    CMD curl --silent --show-error --fail "http://localhost:8080/up" || exit 1
