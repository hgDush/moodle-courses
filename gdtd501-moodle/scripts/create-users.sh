#!/usr/bin/env bash
# Creates 1 manager, 2 teachers and 10 test students (invented names) from scripts/users.csv.
# - manager1 gets the system role "manager" (sysrole1 column)
# - students are put in the cohorts gdtd501-blended / gdtd501-mooc (created automatically)
# - no passwords in the file: Moodle generates one per user and e-mails it
#   (cron sends the mails within a minute -> read them in Mailpit, http://localhost:8025)
# Teachers are enrolled as "teacher" in the course later by scripts/build-course.sh.
set -euo pipefail
export MSYS_NO_PATHCONV=1   # Git Bash on Windows: do not rewrite /container/paths
cd "$(dirname "$0")/.."
docker compose cp scripts/users.csv php:/tmp/users.csv
docker compose exec -T -u www-data php php public/admin/tool/uploaduser/cli/uploaduser.php \
  --file=/tmp/users.csv --uutype=0 --uupasswordnew=1 --uuforcepasswordchange=0
