# Vercel container deployment for Laravel (FrankenPHP + Caddy).
# The legacy vercel-php serverless runtime no longer boots on Vercel's
# 2026 Rust/Node bootstrap (ERR_MODULE_NOT_FOUND: launcher.launcher),
# so the app is served from a container instead.

FROM node:22-bookworm-slim AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build

FROM dunglas/frankenphp:1-php8.4-bookworm AS base

# bcmath is required for decimal-safe payment comparisons; pdo_pgsql for Neon.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions intl zip bcmath pdo_pgsql pgsql opcache \
    && printf '%s\n' \
        'upload_max_filesize=32M' \
        'post_max_size=40M' \
        'memory_limit=512M' \
        'max_execution_time=60' \
        'opcache.memory_consumption=192' \
        'opcache.max_accelerated_files=20000' \
        'opcache.validate_timestamps=0' \
        'opcache.jit=tracing' \
        'opcache.jit_buffer_size=64M' \
        > "$PHP_INI_DIR/conf.d/zz-undangan.ini"

WORKDIR /app

FROM base AS dependencies

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader \
    --prefer-dist

COPY . .
# Build-only APP_KEY so artisan can boot during image build; runtime values
# still come from Vercel environment variables.
RUN export APP_KEY=base64:QUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUE= \
    && mkdir -p \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && composer dump-autoload --no-dev --classmap-authoritative \
    && php artisan event:cache \
    && php artisan route:cache \
    && php artisan view:cache

FROM base AS runtime

COPY --from=dependencies --chown=www-data:www-data /app /app
COPY --from=assets --chown=www-data:www-data /app/public/build /app/public/build
COPY --chown=www-data:www-data Caddyfile /etc/frankenphp/Caddyfile

RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /config/caddy /data/caddy

ENV PORT=80 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

USER www-data

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
