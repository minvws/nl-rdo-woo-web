# syntax=docker/dockerfile:1
# check=error=true

# Latest version of php-extension-installer: https://hub.docker.com/r/mlocati/php-extension-installer/tags
FROM mlocati/php-extension-installer:2.13.4 AS php_extension_installer

# Latest version of PHP base image: https://hub.docker.com/_/php/tags
FROM php:8.4.28-apache-trixie AS base

ARG USER=woopie
ARG GROUP=woopie
ARG USER_UID=1000
ARG USER_GID=1000

ARG DEBIAN_FRONTEND=noninteractive

ARG XDG_CONFIG_HOME="/home/$USER/config"
ENV XDG_CONFIG_HOME=$XDG_CONFIG_HOME

ARG XDG_DATA_HOME="/home/$USER/data"
ENV XDG_DATA_HOME=$XDG_DATA_HOME

ARG XDG_CACHE_HOME="/home/$USER/cache"
ENV XDG_CACHE_HOME=$XDG_CACHE_HOME

ENV LANG=C.UTF-8

WORKDIR /var/www/html

RUN --mount=type=bind,from=php_extension_installer,source=/usr/bin/install-php-extensions,target=/usr/local/bin/install-php-extensions \
    apt-get update \
    && apt-get install --assume-yes --no-install-recommends \
        pdftk \
        tesseract-ocr \
        tesseract-ocr-nld \
        poppler-utils \
        xlsx2csv \
        7zip \
        qrencode \
    && install-php-extensions \
        pdo_pgsql \
        intl \
        sockets \
        zip \
        gd \
        pcntl \
        amqp \
        apcu \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    # Create $USER and $GROUP
    && (getent group "$USER_GID" >/dev/null || groupadd --gid "$USER_GID" "$GROUP") \
    && useradd --uid "$USER_UID" --gid "$USER_GID" --create-home "$USER" --shell /bin/bash \
    # Cleanup
    && apt-get autoremove --assume-yes \
    && apt-get clean --assume-yes \
    && rm -rf /var/lib/apt/lists/* \
    && rm -rf /tmp/*

USER $USER

# Latest version of Composer: https://hub.docker.com/r/composer/composer/tags
FROM composer/composer:2.11.3-bin AS composer

# Latest version of node: https://hub.docker.com/_/node/tags
FROM node:26.14.0-trixie-slim AS node

# Node 25+ no longer bundles corepack
# Latest version of corepack: https://www.npmjs.com/package/corepack
RUN npm install --global corepack@0.36.0

# Latest version of Symfony CLI: https://github.com/symfony-cli/symfony-cli/pkgs/container/symfony-cli
FROM ghcr.io/symfony-cli/symfony-cli:5.23.0 AS symfony_cli

FROM base AS dev

USER root

ARG TARGETARCH
ARG DEBIAN_FRONTEND=noninteractive

# Latest version of fixuid: https://github.com/boxboat/fixuid/releases/latest
ARG FIXUID_VERSION=0.6.0

ENV PNPM_CONFIG_STORE_DIR="$XDG_DATA_HOME/pnpm/store"

ENV COREPACK_ENABLE_DOWNLOAD_PROMPT=0

COPY --from=composer /composer /usr/local/bin/composer

COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules

COPY --from=symfony_cli /usr/local/bin/symfony /usr/local/bin/symfony

COPY --link ./docker/php/dev-files/ /

SHELL ["/bin/bash", "-o", "pipefail", "-c"]

RUN --mount=type=bind,from=php_extension_installer,source=/usr/bin/install-php-extensions,target=/usr/local/bin/install-php-extensions \
    apt-get update \
    && apt-get install --assume-yes --no-install-recommends \
        vim \
        git \
        wait-for-it \
        unzip \
    # Download Composer keys
    && mkdir -p "$XDG_CONFIG_HOME/composer" \
    && curl -fsSLo "$XDG_CONFIG_HOME/composer/keys.dev.pub" https://composer.github.io/snapshots.pub \
    && curl -fsSLo "$XDG_CONFIG_HOME/composer/keys.tags.pub" https://composer.github.io/releases.pub \
    && chmod 644 "$XDG_CONFIG_HOME/composer/keys.dev.pub" "$XDG_CONFIG_HOME/composer/keys.tags.pub" \
    # Install Xdebug and pcov PHP extensions
    && install-php-extensions \
        xdebug \
        pcov \
    && cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini" \
    && curl -fsSLo /tmp/fixuid.tar.gz "https://github.com/boxboat/fixuid/releases/download/v$FIXUID_VERSION/fixuid-${FIXUID_VERSION}-linux-${TARGETARCH}.tar.gz" \
    && tar -xf /tmp/fixuid.tar.gz -C /usr/local/bin fixuid \
    && chown root:root /usr/local/bin/fixuid \
    && chmod 4755 /usr/local/bin/fixuid \
    && rm /tmp/fixuid.tar.gz \
    && mkdir -p \
        /etc/fixuid \
        "$XDG_DATA_HOME" \
        "$XDG_CONFIG_HOME" \
        "$XDG_CACHE_HOME" \
        "$XDG_CACHE_HOME/composer" \
        "$PNPM_CONFIG_STORE_DIR" \
    && apt-get update \
    && apt-get install --assume-yes --no-install-recommends \
        gcc \
        g++ \
        make \
    && ln -s ../lib/node_modules/corepack/dist/corepack.js /usr/local/bin/corepack \
    && corepack enable pnpm \
    && chown -R "$USER_UID":"$USER_GID" \
        "$XDG_DATA_HOME" \
        "$XDG_CONFIG_HOME" \
        "$XDG_CACHE_HOME" \
    # Cleanup
    && apt-get autoremove --assume-yes \
    && apt-get clean --assume-yes \
    && rm -rf /var/lib/apt/lists/* \
    && rm -rf /tmp/* \
    && cat <<EOF > /etc/fixuid/config.yml
user: $USER
group: $(id -gn "$USER")
paths:
  - /var/www/html
  - "/home/$USER"
  - "$XDG_DATA_HOME"
  - "$XDG_CONFIG_HOME"
  - "$XDG_CACHE_HOME"
  - "$XDG_CACHE_HOME/composer"
  - "$PNPM_CONFIG_STORE_DIR"

EOF

RUN a2dissite 000-default \
    && a2ensite woo \
    && a2enconf server-name \
    && a2enmod ssl headers rewrite

ENTRYPOINT ["docker-php-dev-entrypoint"]
CMD ["apache2-foreground"]

USER $USER

RUN --mount=type=bind,source=package.json,target=/mnt/package.json \
    corepack install --global "$(node -p "require('/mnt/package.json').packageManager")" \
    && pnpm --version

FROM base AS vendor

COPY composer.json composer.lock symfony.lock ./

# Without scripts, because auto-scripts clear the cache of the minvws tenant. The secret is empty when no token is passed.
RUN --mount=type=bind,from=composer,source=/composer,target=/usr/local/bin/composer \
    --mount=type=secret,id=github_token,env=GITHUB_TOKEN \
    if [ -n "$GITHUB_TOKEN" ]; then export COMPOSER_AUTH="{\"github-oauth\":{\"github.com\":\"$GITHUB_TOKEN\"}}"; fi \
    && composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress

COPY apps apps
COPY src src
COPY tenants tenants

# Runs pre-autoload-dump, which removes the unused AWS services, and the symfony/runtime plugin.
RUN --mount=type=bind,from=composer,source=/composer,target=/usr/local/bin/composer \
    composer dump-autoload --no-dev --classmap-authoritative --no-interaction

FROM scratch AS vendor-files

COPY --from=vendor /var/www/html/vendor /

# For local development: vendor without the scripts, which need the whole application. composer:install runs them
# afterwards.
FROM base AS vendor-dev

COPY composer.json composer.lock symfony.lock ./

RUN --mount=type=bind,from=composer,source=/composer,target=/usr/local/bin/composer \
    --mount=type=secret,id=github_token,env=GITHUB_TOKEN \
    if [ -n "$GITHUB_TOKEN" ]; then export COMPOSER_AUTH="{\"github-oauth\":{\"github.com\":\"$GITHUB_TOKEN\"}}"; fi \
    && composer install --no-scripts --no-autoloader --no-interaction --no-progress

COPY apps apps
COPY src src
COPY tenants tenants
COPY tests tests

RUN --mount=type=bind,from=composer,source=/composer,target=/usr/local/bin/composer \
    composer dump-autoload --no-interaction

FROM scratch AS vendor-dev-files

COPY --from=vendor-dev /var/www/html/vendor /

FROM node AS node-modules

ENV COREPACK_ENABLE_DOWNLOAD_PROMPT=0
# The store of the dev image, so its pnpm accepts an exported node_modules instead of reinstalling it.
ENV PNPM_CONFIG_STORE_DIR=/home/woopie/data/pnpm/store

WORKDIR /app

COPY package.json pnpm-lock.yaml pnpm-workspace.yaml ./
COPY assets/vendor/ux-vue assets/vendor/ux-vue

RUN corepack enable pnpm \
    && pnpm install --frozen-lockfile

FROM scratch AS node-modules-files

COPY --from=node-modules /app/node_modules /

FROM node-modules AS assets

# Tailwind scans the whole project for class names, so this needs every source file and not only assets/.
COPY . .

ARG REVISION
RUN REVISION="${REVISION:-unknown}" pnpm run build

FROM scratch AS assets-files

COPY --from=assets /app/public/build /build/
COPY --from=assets /app/public/api/index.html /api/index.html
COPY --from=assets /app/public/api/assets/ /api/assets/

FROM scratch AS version-files

ARG VERSION
ARG REVISION

COPY <<EOF /version.json
{"version": "${VERSION:-dev}", "git_ref": "${REVISION:-unknown}"}
EOF

FROM base AS app

USER root

ENV APP_ENV=prod
ENV APP_DEBUG=0
# Monolog logs to syslog in prod by default, which a container doesn't have.
ENV LOG_OUTPUT=stderr

COPY --link ./docker/php/app-files/ /

RUN a2dissite 000-default \
    && a2ensite woo \
    && a2enconf woo

# Owned by root, so the application can only write to var/.
COPY --link composer.json .env .db_requirements ./
COPY --link bin/console bin/console
COPY --link apps apps
COPY --link config config
COPY --link migrations migrations
COPY --link public public
COPY --link src src
COPY --link templates templates
COPY --link tenants tenants
COPY --link translations translations
COPY --link --from=vendor /var/www/html/vendor vendor
COPY --link --from=assets /app/public/build public/build
COPY --link --from=version-files /version.json public/version.json

RUN install -d -o "$USER" -g "$USER_GID" var var/cache var/log

USER $USER

FROM app AS release

ARG APP_ID
ARG TENANT_ID
ENV APP_ID=$APP_ID
ENV TENANT_ID=$TENANT_ID

# The compiled container uses it as its build time, so the same commit gives the same cache.
ARG SOURCE_DATE_EPOCH

USER root

# Without a network, so a warmup that tries to reach a service fails the build. assets:install writes to public/, which
# is owned by root, and the kernel it boots writes var/cache, hence the chown.
RUN --network=none bin/console assets:install public \
    && bin/console cache:warmup \
    && chown -R "$USER":"$USER_GID" var

USER $USER

# php:*-apache stops with SIGWINCH, Apache's graceful stop, which messenger:consume ignores, so it would only stop on
# SIGKILL at the end of the grace period, possibly in the middle of a message.
FROM release AS worker-release

STOPSIGNAL SIGTERM

# Bake replaces these with the release images of the same tenant, so the specs come from the code and config that ship.
# With plain `docker build` they fall back to app.
FROM app AS publication-api-release
FROM app AS admin-release

# The memory_limit is for the fallback, which compiles the container from scratch.
FROM publication-api-release AS openapi-publication-api

ARG TENANT_ID

RUN --network=none mkdir -p /tmp/openapi/publication/v1 \
    && php -d memory_limit=512M bin/console --tenant="$TENANT_ID" --id=publication_api api:openapi:export --output /tmp/openapi/publication/v1/openapi.json \
    && php -d memory_limit=512M bin/console --tenant="$TENANT_ID" --id=publication_api api:openapi:export --output /tmp/openapi/publication/v1/openapi.yaml --yaml

FROM admin-release AS openapi-admin

ARG TENANT_ID

RUN --network=none mkdir -p /tmp/openapi/admin \
    && php -d memory_limit=512M bin/console --tenant="$TENANT_ID" --id=admin api:openapi:export --output /tmp/openapi/admin/openapi.json \
    && php -d memory_limit=512M bin/console --tenant="$TENANT_ID" --id=admin api:openapi:export --output /tmp/openapi/admin/openapi.yaml --yaml

FROM scratch AS api-docs-files

COPY --from=assets /app/public/api/index.html /
COPY --from=assets /app/public/api/assets/ /assets/
COPY --from=openapi-publication-api /tmp/openapi/ /
COPY --from=openapi-admin /tmp/openapi/ /

# Only admin has bundle assets to install (API Platform).
FROM scratch AS bundles-files

COPY --from=admin-release /var/www/html/public/bundles/ /

FROM nginxinc/nginx-unprivileged:1.31.7-alpine3.24 AS api-docs

COPY docker/static/default.conf /etc/nginx/conf.d/default.conf
COPY --from=api-docs-files / /usr/share/nginx/html/api/
