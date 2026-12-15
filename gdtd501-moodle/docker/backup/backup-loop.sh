#!/bin/sh
# Runs inside the "backup" container (postgres:17-alpine).
# Once a day at 02:30 (container time) it makes:
#   backups/<stamp>/moodle-db.sql.gz      - pg_dump of the Moodle database
#   backups/<stamp>/moodledata.tar.gz     - archive of the moodledata volume
# and deletes backups older than BACKUP_KEEP_DAYS.
# Run once now:  docker compose exec backup sh /scripts/backup-once.sh
set -eu

while true; do
  now=$(date +%H%M)
  if [ "$now" = "0230" ]; then
    sh /scripts/backup-once.sh || echo "backup failed at $(date)"
    sleep 61
  fi
  sleep 30
done
