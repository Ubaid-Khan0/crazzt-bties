#!/usr/bin/env sh
set -eu

if [ "$#" -ne 1 ]; then
    echo "Usage: ./deploy/restore.sh backups/crazzy-bites-TIMESTAMP.sql.gz" >&2
    exit 1
fi

cd "$(dirname "$0")/.."
backup_file="$1"
test -f "$backup_file"
set -a
. ./.env.production
set +a

gzip -dc "$backup_file" | docker compose --env-file .env.production -f compose.prod.yaml exec -T postgres \
    psql --set ON_ERROR_STOP=on --username="$DB_USERNAME" "$DB_DATABASE"

echo "Restore completed from: $backup_file"

