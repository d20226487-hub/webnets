#!/bin/sh
# Update the server in one go: new code, rebuilt container, then the disk space a rebuild leaves behind.
#
#   sh deploy/update.sh            the setup is found by itself (Traefik when its Caddy container runs, else nginx/VPS)
#   sh deploy/update.sh traefik    behind the shared Traefik (deploy/traefik/README.md)
#   sh deploy/update.sh vps        nginx on the host (deploy/nginx/README.md)
#
# Docker never removes old images or build cache by itself; this script does after every update. Container logs
# need nothing: the compose files cap them, and the app trims its own logs.
set -eu

cd "$(dirname "$0")/.."

setup="${1:-}"
if [ -z "$setup" ]; then
    if docker ps --format '{{.Names}}' | grep -qx 'website-gallery-caddy'; then
        setup=traefik
    else
        setup=vps
    fi
fi
case "$setup" in
    traefik) files="-f docker-compose.yml -f docker-compose.traefik.yml" ;;
    vps)     files="-f docker-compose.yml -f docker-compose.vps.yml" ;;
    *) echo "Unknown setup '$setup': use traefik or vps." >&2; exit 2 ;;
esac
echo "== Setup: $setup"

echo "== New code"
git pull --ff-only

echo "== Container (rebuilt only when the Dockerfile changed)"
# shellcheck disable=SC2086
docker compose $files up -d --build
# shellcheck disable=SC2086
docker compose $files restart gallery   # copies the new code into the container

echo "== Disk space"
docker image prune -f                          # old images a rebuild left behind (~1.7 GB each); images in use stay
docker builder prune -f --filter until=168h    # build cache older than a week
docker system df

echo "== Done. After an engine update, rebuild the jobs that need it («Пересобрать всё»)."
