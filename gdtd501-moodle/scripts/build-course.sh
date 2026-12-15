#!/usr/bin/env bash
# Builds the complete GDTD-501 course (re-runnable: an existing GDTD-501 course is deleted first).
#   1. build-course.php      - course, 7 module sections, Module 3 with 7 5E sub-sections, groups, standard activities
#   2. build-assessment.php  - question bank (GIFT import), final test, PTDT rubrics
#   3. deploy-h5p.php        - 12 H5P elements: validated, Content bank + H5P activities
#   4. finalize.php          - sequential access, gradebook categories, micro-credential badge
# The H5P packages are built beforehand by course/tools/build_h5p.py (see README "Course build").
set -euo pipefail
export MSYS_NO_PATHCONV=1   # Git Bash on Windows: do not rewrite /container/paths
cd "$(dirname "$0")/.."

docker compose exec -T -u root php rm -rf /opt/course
docker compose cp course php:/opt/course
docker compose exec -T -u root php chown -R www-data:www-data /opt/course
for step in build-course build-assessment deploy-h5p finalize; do
  echo "================ $step"
  docker compose exec -T -u www-data php php /opt/course/$step.php
done
docker compose exec -T -u www-data php php admin/cli/purge_caches.php
echo "Course GDTD-501 built."
