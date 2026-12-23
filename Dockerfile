# One image for the web server, the queue worker and the scheduler. The web server (FrankenPHP) asks for its own
# HTTPS certificate, so nothing stands in front of the app.
FROM dunglas/frankenphp:1-php8.5 AS base
RUN install-php-extensions bcmath intl pcntl pdo_pgsql redis-6.3.0

# PHP and Node together, because the build of the front end asks Laravel for the addresses.
FROM base AS build
RUN apt-get update && apt-get install -y --no-install-recommends unzip
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/
COPY --from=node:22-slim /usr/local /usr/local
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-progress
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY . .
# The key is only for this step: listing the addresses starts the sessions, which want one.
RUN composer dump-autoload --no-dev --optimize && APP_KEY=$(php artisan key:generate --show) npm run build

FROM base
COPY . .
COPY --from=build /app/vendor vendor
COPY --from=build /app/bootstrap/cache bootstrap/cache
COPY --from=build /app/public/build public/build
# An error's trace leaves out what someone typed, and nobody has to know our version of PHP.
RUN printf 'zend.exception_ignore_args = On\nexpose_php = Off\n' >"$PHP_INI_DIR/conf.d/app.ini" \
    && chown -R www-data: storage bootstrap/cache /data /config
USER www-data
