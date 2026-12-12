#!/usr/bin/env sh
set -eu

cd "$(dirname "$0")/.."
mkdir -p backups
timestamp="$(date -u +%Y%m%dT%H%M%SZ)"
set -a
. ./.env.production
set +a

docker compose --env-file .env.production -f compose.prod.yaml exec -T postgres \
    pg_dump --clean --if-exists --no-owner --username="$DB_USERNAME" "$DB_DATABASE" \
    | gzip > "backups/crazzy-bites-$timestamp.sql.gz"

find backups -type f -name 'crazzy-bites-*.sql.gz' -mtime +14 -delete
echo "Backup created: backups/crazzy-bites-$timestamp.sql.gz"

