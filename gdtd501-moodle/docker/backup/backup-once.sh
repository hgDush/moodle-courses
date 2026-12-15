#!/bin/sh
# One backup run: database dump + moodledata archive.
set -eu
stamp=$(date +%Y%m%d-%H%M%S)
dir="/backups/$stamp"
mkdir -p "$dir"

echo "[$(date)] dumping database $DB_NAME ..."
pg_dump -h "${DB_HOST:-db}" -U "$DB_USER" -d "$DB_NAME" --no-owner --clean --if-exists \
  | gzip > "$dir/moodle-db.sql.gz"

echo "[$(date)] archiving moodledata (without caches) ..."
tar -czf "$dir/moodledata.tar.gz" -C /var/moodledata \
  --exclude=./cache --exclude=./localcache --exclude=./sessions --exclude=./temp --exclude=./trashdir .

echo "[$(date)] removing backups older than ${BACKUP_KEEP_DAYS:-7} days"
find /backups -mindepth 1 -maxdepth 1 -type d -mtime +"${BACKUP_KEEP_DAYS:-7}" -exec rm -rf {} +

ls -lh "$dir"
echo "[$(date)] backup finished: $dir"
