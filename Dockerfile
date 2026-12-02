# syntax=docker/dockerfile:1

# Stages:
#   base       -> PHP runtime + the extensions the app needs (shared by every stage)
#   vendor     -> Composer dependencies + application code
#   assets     -> Vite client + SSR builds (npm and node_modules only ever live here)
#   build      -> app code + built assets + SSR bundle + Filament caches, ready to copy
#   production -> slim runtime: base + the built app + Node for the SSR bundle; no Composer,
#                 npm or CLI clients

############################################
# base
############################################
FROM serversideup/php:8.5-frankenphp-alpine AS base

USER root
# The serversideup image already ships pdo_mysql, pdo_sqlite, redis, opcache and zip.
# intl -> required by the app, gd -> image variants (intervention/image).
# install-php-extensions skips anything already present, so listing them all is safe.
RUN install-php-extensions intl gd pdo_mysql pdo_sqlite redis

USER www-data
WORKDIR /var/www/html

############################################
# vendor
############################################
FROM base AS vendor

# Dependencies first: this layer is reused until composer.json / composer.lock change.
# The base image's Composer is used here and removed from the final image.
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

# Application code, then generate the optimized autoloader (also runs package:discover etc.).
# There is no .env and no database at build time: DB_CONNECTION=sqlite and CACHE_STORE=array keep any
# package discovery or cache clears from trying to reach external services.
# storage/ content is not copied (.dockerignore: it is runtime state kept in a volume), so create
# the directories package:discover, the build steps below and the entrypoint expect.
COPY --chown=www-data:www-data . .
RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && DB_CONNECTION=sqlite CACHE_STORE=array SESSION_DRIVER=array composer dump-autoload --no-dev --optimize --no-interaction

############################################
# assets (needs PHP + vendor/ for the Wayfinder Vite plugin and Filament theme CSS)
############################################
FROM vendor AS assets

USER root
RUN apk add --no-cache nodejs npm

# The .env file is NOT part of the image, so VITE_* values must be passed as build args.
ARG VITE_APP_NAME=Laravel
ENV VITE_APP_NAME=$VITE_APP_NAME

RUN npm ci
RUN DB_CONNECTION=sqlite CACHE_STORE=array SESSION_DRIVER=array NODE_OPTIONS=--max-old-space-size=512 npm run build:ssr

############################################
# build: everything the runtime needs, in one directory
############################################
FROM vendor AS build

COPY --from=assets --chown=www-data:www-data /var/www/html/public/build ./public/build
# The server-side rendering bundle: self-contained (vite.config.ts `ssr.noExternal`), so the
# runtime needs Node itself but no node_modules. The `ssr` compose service runs it.
COPY --from=assets --chown=www-data:www-data /var/www/html/bootstrap/ssr ./bootstrap/ssr

# Pre-build Filament's component + icon caches into the image (optional optimization, never fatal).
RUN DB_CONNECTION=sqlite CACHE_STORE=array SESSION_DRIVER=array php artisan filament:optimize || echo "filament:optimize skipped"

############################################
# production: the image that is deployed
############################################
FROM base AS production

LABEL org.opencontainers.image.title="Green Veil" \
      org.opencontainers.image.description="Green Veil cosmetics shop (Laravel, FrankenPHP)"

USER root
# Startup scripts: run in alphabetical order before the web server starts.
# (RUN chmod rather than COPY --chmod keeps the file buildable without BuildKit,
# which the server's local-build fallback may not have.)
COPY docker/entrypoint.d/ /etc/entrypoint.d/
# Composer comes with the base image; the runtime installs nothing, so drop it.
# Node (without npm) runs the Inertia SSR server in the `ssr` service, from the same image.
RUN chmod -R 755 /etc/entrypoint.d/ \
    && rm -f /usr/bin/composer /usr/local/bin/composer \
    && apk add --no-cache nodejs

USER www-data
COPY --from=build --chown=www-data:www-data /var/www/html /var/www/html

# Laravel's health route. The worker and scheduler services override this in compose.yaml
# (they run no web server) with serversideup's healthcheck-queue / healthcheck-schedule.
ENV HEALTHCHECK_PATH=/up
HEALTHCHECK --interval=10s --timeout=5s --start-period=60s --start-interval=2s --retries=6 \
    CMD curl --fail --silent --show-error --max-time 4 -o /dev/null "http://127.0.0.1:${CADDY_HTTP_PORT:-8080}${HEALTHCHECK_PATH}" || exit 1
