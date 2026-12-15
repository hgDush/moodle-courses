#!/usr/bin/env bash
# First-time installation of Moodle from the command line (no web installer).
# Run from the repository root (on Windows: in Git Bash) after "docker compose up -d --build".
#
# Note: admin/cli/install.php refuses to run when config.php already exists.
# Our config.php is baked into the image and reads its values from .env (so no password
# is ever written into a file), therefore we use the CLI sibling admin/cli/install_database.php,
# which creates the database tables and the admin account for an existing config.php.
set -euo pipefail
export MSYS_NO_PATHCONV=1   # Git Bash on Windows: do not rewrite /container/paths
cd "$(dirname "$0")/.."
set -a; source .env; set +a

PHP="docker compose exec -T php"
CFG="docker compose exec -T php php admin/cli/cfg.php"

echo "== 1. Installing Moodle database (this takes 2-5 minutes) =="
$PHP php admin/cli/install_database.php \
  --agree-license \
  --lang=en \
  --adminuser="$ADMIN_USER" \
  --adminpass="$ADMIN_PASSWORD" \
  --adminemail="$ADMIN_EMAIL" \
  --fullname="$SITE_FULLNAME" \
  --shortname="$SITE_SHORTNAME" \
  --supportemail="$ADMIN_EMAIL" \
  --noreplyemail="$NOREPLY_ADDRESS"

echo "== 2. Site settings =="
bash scripts/configure.sh

echo "== 3. Fixing moodledata ownership =="
docker compose exec -T php chown -R www-data:www-data /var/moodledata

echo "Done. Open $MOODLE_WWWROOT and log in as $ADMIN_USER."
