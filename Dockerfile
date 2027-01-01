FROM dunglas/frankenphp:1-php8.4-bookworm AS base
RUN install-php-extensions intl zip pcntl pdo_pgsql pdo_mysql
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'upload_max_filesize=8M\npost_max_size=9M\n' > "$PHP_INI_DIR/conf.d/uploads.ini"
WORKDIR /app

# The frontend build generates typed routes with artisan, so it needs both PHP and Node.
FROM base AS build
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=node:24-bookworm-slim /usr/local /usr/local/node
ENV PATH="/usr/local/node/bin:${PATH}"
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --prefer-dist
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize \
    && npm run build \
    && rm -rf node_modules

FROM base
COPY --from=build --chown=www-data:www-data /app /app
COPY Caddyfile /etc/frankenphp/Caddyfile
RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /config/caddy /data/caddy
ENV PORT=80 APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr TRUSTED_PROXIES=* \
    CACHE_STORE=database SESSION_DRIVER=database QUEUE_CONNECTION=sync REDIS_CLIENT=predis
USER www-data
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
