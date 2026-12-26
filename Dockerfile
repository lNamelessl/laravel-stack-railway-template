# Image of the Laravel Production Stack. The web, worker, scheduler and Reverb services
# all run from this one image; the start command picks the role.
#
#   vendor   Composer installs the PHP dependencies and builds the autoloader
#   assets   Node installs the frontend dependencies and builds them into public/build
#            (after vendor, because Tailwind and Flux are Composer packages)
#   runtime  FrankenPHP in classic mode: one process serves static files and runs PHP
#
# Base images are pinned by digest. Each digest is the multi-architecture index of the
# tag named beside it, as published on 2026-12-26. To take a newer build of a tag,
# look up its current digest and replace it here.
#
#   dunglas/frankenphp:1.14.2-php8.5-bookworm   sha256:9b08c89e0a9423cf93bae4e4390aa1dd13f7c1f3ba06707a05c23031fd637339
#   composer:2.11.4                             sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e
#   node:24.24.0-bookworm-slim                  sha256:57701ab7c5e907b8a28c043c4ae5dad66156fc2016bc05602f07d688cf2c0202

# ---- Stage 0: FrankenPHP with the PHP extensions the stack needs -----------------------------
# pdo_pgsql: Postgres. pcntl + posix: Horizon (process control). redis: Valkey. zip:
# Composer's downloads. The base image ships without them; the helper skips any that exist.
FROM dunglas/frankenphp:1.14.2-php8.5-bookworm@sha256:9b08c89e0a9423cf93bae4e4390aa1dd13f7c1f3ba06707a05c23031fd637339 AS base

RUN install-php-extensions pdo_pgsql pcntl posix redis zip

# ---- Stage 1: PHP dependencies ---------------------------------------------------------------
FROM base AS vendor

COPY --from=composer:2.11.4@sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1
ENV COMPOSER_HOME=/tmp/composer

WORKDIR /app

# composer.lock pins every PHP package. Scripts and the autoloader wait until the
# application code is present.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .

# The autoloader and the package manifest are built once here. "classmap-authoritative"
# makes every later start skip the filesystem scan.
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev --no-interaction \
    && rm -rf /tmp/composer \
        bootstrap/cache/config.php \
        bootstrap/cache/routes-v7.php \
        bootstrap/cache/events.php \
        storage/framework/cache/data \
        storage/framework/views/*.php \
        storage/framework/sessions/* \
        storage/logs/* \
    && mkdir -p storage/framework/cache/data storage/framework/views storage/framework/sessions storage/logs

# ---- Stage 2: frontend assets ----------------------------------------------------------------
FROM node:24.24.0-bookworm-slim@sha256:57701ab7c5e907b8a28c043c4ae5dad66156fc2016bc05602f07d688cf2c0202 AS assets

WORKDIR /app

COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund

# resources/css/app.css imports Flux's stylesheet and scans its Blade stubs in vendor/.
COPY --from=vendor /app/vendor ./vendor

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build

# ---- Stage 3: runtime ------------------------------------------------------------------------
FROM base AS runtime

WORKDIR /app

COPY railway/php.ini /usr/local/etc/php/conf.d/zz-starter.ini
COPY railway/Caddyfile /etc/caddy/Caddyfile

COPY --from=vendor --chown=www-data:www-data /app .
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

# Every literal setting lives in this file (see railway/production.env). Railway adds
# only the values that differ per deployment, as real environment variables.
COPY railway/production.env /app/.env

RUN chmod 755 railway/entrypoint.sh railway/serve.sh

# The application never runs as root. Caddy keeps its state under /tmp because /data
# and /config belong to root in the base image.
ENV XDG_DATA_HOME=/tmp/caddy-data \
    XDG_CONFIG_HOME=/tmp/caddy-config \
    HOME=/tmp

USER www-data

CMD ["/app/railway/entrypoint.sh", "web"]
