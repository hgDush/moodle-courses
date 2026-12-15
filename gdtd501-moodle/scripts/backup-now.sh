#!/usr/bin/env bash
# Make a backup right now (the backup container also does this every day at 02:30).
set -euo pipefail
export MSYS_NO_PATHCONV=1   # Git Bash on Windows: do not rewrite /container/paths
cd "$(dirname "$0")/.."
docker compose exec -T backup sh /scripts/backup-once.sh
