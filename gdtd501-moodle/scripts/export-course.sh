#!/usr/bin/env bash
# Deliverable 2: course backup without user data (.mbz) + MOOC-1 import test.
# Result: course/export/GDTD-501_course_no-users.mbz ; the H5P files are in course/h5p/*.h5p
set -euo pipefail
export MSYS_NO_PATHCONV=1
cd "$(dirname "$0")/.."
docker compose cp course/export.php php:/opt/course/export.php
docker compose exec -T -u www-data php php /opt/course/export.php
mkdir -p course/export
docker compose cp php:/opt/course/export/GDTD-501_course_no-users.mbz course/export/
echo "Saved course/export/GDTD-501_course_no-users.mbz"
