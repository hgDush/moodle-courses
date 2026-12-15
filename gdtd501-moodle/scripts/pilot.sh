#!/usr/bin/env bash
# SIMULATED pilot: 10 test students go through Module 3, then the data are exported anonymised (P01-P10)
# to course/pilot/data/ and analysed with pandas.
#   bash scripts/pilot.sh            (run once on a freshly built course: bash scripts/build-course.sh)
set -euo pipefail
export MSYS_NO_PATHCONV=1
cd "$(dirname "$0")/.."
docker compose exec -T -u root php rm -rf /opt/course/pilot
docker compose cp course/pilot php:/opt/course/pilot
docker compose exec -T -u root php chown -R www-data:www-data /opt/course/pilot
docker compose exec -T -u www-data php php /opt/course/pilot/pilot-simulate.php
docker compose exec -T -u www-data php php /opt/course/pilot/pilot-export.php /opt/course/pilot/data
OUT=${1:-data}
rm -rf "course/pilot/$OUT"
docker compose cp php:/opt/course/pilot/data "course/pilot/$OUT"
echo "Export in course/pilot/data. Analyse with: python course/pilot/analyse_pilot.py course/pilot/data course/pilot/pilot-report.md"
