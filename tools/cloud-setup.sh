#!/usr/bin/env bash
# Gets a cloud session or a CI runner ready: PHP, the services, dependencies, a seeded database, the
# built frontend. Run it again any time for a fresh database. On your own machine, use Sail (README.md).
set -euo pipefail
cd "$(dirname "$0")/.."

export COMPOSER_ALLOW_SUPERUSER=1
as_root() { if [ "$(id -u)" = 0 ]; then "$@"; else sudo "$@"; fi; }

if ! php -r 'exit(PHP_VERSION_ID >= 80500 ? 0 : 1);' 2>/dev/null; then
    as_root add-apt-repository -y ppa:ondrej/php
    as_root apt-get install -y php8.5-{cli,bcmath,curl,gd,intl,mbstring,pgsql,redis,xml,zip}
    as_root update-alternatives --set php /usr/bin/php8.5
fi

if ! docker info >/dev/null 2>&1; then
    as_root sh -c 'nohup dockerd >/var/log/dockerd.log 2>&1 &'
    timeout 30 sh -c 'until docker info >/dev/null 2>&1; do sleep 1; done'
fi

# The services answer to the same names here as inside Sail, so one .env fits both.
for name in pgsql redis mailpit; do
    grep -qw "$name" /etc/hosts || echo "127.0.0.1 $name" | as_root tee -a /etc/hosts >/dev/null
done

[ -f .env ] || sed 's#^APP_URL=.*#APP_URL=http://localhost:8000#' .env.example >.env

# Before the services: compose.yaml mounts a file from vendor/.
composer install --no-interaction --no-progress
npm ci --no-audit --no-fund
docker compose up -d --wait pgsql redis mailpit

grep -q '^APP_KEY=.' .env || php artisan key:generate
grep -q '^RECORDS_KEY=.' .env || echo "RECORDS_KEY=$(php artisan key:generate --show)" >>.env
php artisan migrate:fresh --seed
npm run build

echo "Ready. Checks: composer ci:check. App: php artisan serve, then http://localhost:8000"
