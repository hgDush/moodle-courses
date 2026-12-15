#!/usr/bin/env bash
# Restore a backup made by backup-once.sh onto this (possibly brand-new) system.
#   bash scripts/restore.sh backups/20261215-023000
# Test on a clean system:
#   docker compose down -v          # deletes database + moodledata volumes!
#   docker compose up -d --build
#   bash scripts/restore.sh backups/<stamp>
set -euo pipefail
export MSYS_NO_PATHCONV=1   # Git Bash on Windows: do not rewrite /container/paths
cd "$(dirname "$0")/.."
set -a; source .env; set +a

SRC=${1:?usage: restore.sh backups/<stamp>}
STAMP=$(basename "$SRC")
[ -f "backups/$STAMP/moodle-db.sql.gz" ] || { echo "backups/$STAMP/moodle-db.sql.gz not found"; exit 1; }

echo "== Stopping Moodle (web, php, cron) =="
docker compose stop caddy nginx cron php

echo "== Restoring database =="
docker compose up -d db
until docker compose exec -T db pg_isready -U "$DB_USER" -d "$DB_NAME" >/dev/null; do sleep 2; done
docker compose exec -T backup sh -c "gunzip -c /backups/$STAMP/moodle-db.sql.gz | psql -q -h db -U $DB_USER -d $DB_NAME -v ON_ERROR_STOP=1" >/dev/null

echo "== Restoring moodledata =="
docker compose run --rm --no-deps -T -u root --entrypoint sh php -c \
  "find /var/moodledata -mindepth 1 -delete" 
docker compose exec -T backup cat "/backups/$STAMP/moodledata.tar.gz" | \
  docker compose run --rm --no-deps -T -u root --entrypoint sh php -c \
  "tar -xzf - -C /var/moodledata && chown -R www-data:www-data /var/moodledata"

echo "== Starting Moodle and purging caches =="
docker compose up -d
docker compose exec -T -u www-data php php admin/cli/purge_caches.php
echo "Restore of $STAMP finished. Open $MOODLE_WWWROOT"
