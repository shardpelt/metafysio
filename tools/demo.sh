#!/usr/bin/env bash
# Puts the demo on a server, or a newer version of it. Runs on your own machine; the server only needs Docker.
# How to get there: docs/recipes.md, "Put the demo online".
set -euo pipefail
cd "$(dirname "$0")/.."

if [ $# -ne 2 ]; then
    echo "Use: tools/demo.sh root@<address of the server> <web address of the demo>" >&2
    exit 1
fi

export DOCKER_HOST="ssh://$1" SITE_ADDRESS="$2"

if [ ! -f .env.demo ]; then
    (
        umask 077
        printf 'APP_KEY=base64:%s\nRECORDS_KEY=base64:%s\nDEMO_PASSWORD=%s\n' \
            "$(openssl rand -base64 32)" "$(openssl rand -base64 32)" "$(openssl rand -hex 6)" >.env.demo
    )
fi

docker compose -f compose.demo.yaml up -d --build --wait
docker compose -f compose.demo.yaml exec -T web php artisan migrate:fresh --seed --force

echo
echo "Online: https://$SITE_ADDRESS"
echo "User name demo, password $(sed -n 's/^DEMO_PASSWORD=//p' .env.demo)"
