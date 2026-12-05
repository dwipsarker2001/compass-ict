#!/usr/bin/env bash
# Server-side deploy. Invoked by GitHub Actions through a restricted SSH key
# (authorized_keys forced command), or manually:  ~/compass-ict/deploy.sh
set -euo pipefail
cd "$(dirname "$0")"

COMPOSE=(docker compose -f docker-compose.yml -f docker-compose.prod.yml)
exec 9>/tmp/compass-ict-deploy.lock
flock -n 9 || { echo "Another deploy is running"; exit 1; }

PREV=$(git rev-parse HEAD)
git fetch --quiet origin main
git reset --hard --quiet origin/main
echo "Deploying $(git rev-parse --short HEAD) (was ${PREV:0:7})"

"${COMPOSE[@]}" up -d --build --remove-orphans

for i in $(seq 1 30); do
  code=$(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8090/ || true)
  if [ "$code" = "200" ]; then
    echo "Healthy (HTTP 200)"
    docker image prune -f >/dev/null
    exit 0
  fi
  sleep 2
done

echo "Health check failed (last HTTP $code) - rolling back to ${PREV:0:7}"
git reset --hard --quiet "$PREV"
"${COMPOSE[@]}" up -d --build
exit 1
