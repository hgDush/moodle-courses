#!/usr/bin/env bash
# Site settings required by the assignment, applied with admin/cli/cfg.php
# (each line = one setting you can also find in Site administration).
# PHPCMD can be overridden for testing outside Docker.
set -euo pipefail
export MSYS_NO_PATHCONV=1   # Git Bash on Windows: do not rewrite /container/paths
cd "$(dirname "$0")/.."
PHPCMD=${PHPCMD:-"docker compose exec -T -u www-data php php"}
cfg() { $PHPCMD admin/cli/cfg.php --name="$1" --set="$2" ${3:+--component="$3"}; }

# Security
cfg registerauth ""                 # self-registration OFF (Authentication > Manage authentication)
cfg authpreventaccountcreation 1    # no accounts created by external auth plugins
cfg forcelogin 1                    # course not open to guests until licence is cleared (assignment rule)
cfg guestloginbutton 0

# Course features
cfg enablecompletion 1              # activity completion (Advanced features)
cfg enableavailability 1            # access restrictions
cfg enablebadges 1                  # badges for the micro-credential
cfg enableoutcomes 0
cfg timezone Europe/Riga

# Mobile app (to test every H5P element on a phone)
cfg enablewebservices 1
cfg enablemobilewebservice 1

# Automated course backups every day (Site administration > Courses > Backups)
cfg backup_auto_active 1 backup
cfg backup_auto_weekdays 1111111 backup
cfg backup_auto_hour 2 backup
cfg backup_auto_minute 0 backup
cfg backup_auto_storage 0 backup     # course backup area
cfg backup_auto_max_kept 7 backup

# H5P: download the current H5P content types from h5p.org now (normally a weekly task)
$PHPCMD admin/cli/scheduled_task.php --execute='\core\task\h5p_get_content_types_task'

$PHPCMD admin/cli/purge_caches.php
echo "Settings applied."
