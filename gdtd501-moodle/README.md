# GDTD-501 Moodle platform (Docker)

Moodle **5.3.2 LTS** for the course *Gender and Digital Transformation in Diplomacy* (GDTD-501,
Public University "Kadri Zeka", AGILE project). Everything runs in Docker; the only things you
write by hand are the values in `.env`.

## Architecture

```
 browser ──HTTPS:443──► caddy ──HTTP:80──► nginx ──FastCGI:9000──► php (PHP-FPM 8.3)
                                         (serves /public)           │        │
                                                                    ▼        ▼
                         cron (cron.php every minute) ──────►   db (PostgreSQL 17)
                         mailpit (test SMTP, inbox :8025)      moodledata volume
                         backup (daily pg_dump + moodledata archive → ./backups)
```

| Service | Image | What it does | Data |
|---|---|---|---|
| `caddy` | caddy:2.10-alpine | HTTPS reverse proxy. For `localhost` it signs its own certificate (local CA); for a real domain it gets Let's Encrypt automatically | `caddy_data` volume |
| `nginx` | built from `docker/moodle/Dockerfile` (target `web`) | Serves static files from Moodle's `public/` directory (new 5.1+ layout), sends `.php` and routed URLs (`r.php`) to PHP-FPM, hides internal files | – |
| `php` | built (target `php`) from php:8.3-fpm-bookworm | Runs Moodle. All extensions required by `admin/environment.xml` for 5.3 are installed | `moodledata` volume |
| `cron` | same image as `php` | Runs `admin/cli/cron.php` every 60 s (scheduled tasks, mail, badges, completion) | `moodledata` |
| `db` | postgres:17-alpine | Moodle database. **Moodle 5.3 requires PostgreSQL ≥ 17** | `dbdata` volume |
| `mailpit` | axllent/mailpit | Catches all outgoing e-mail; web inbox at http://localhost:8025 | – |
| `backup` | postgres:17-alpine | Every day at 02:30 (UTC): `pg_dump` + `tar` of moodledata into `./backups/<date>/`, keeps 7 days | `./backups` |

Version choices (checked against the official docs, see prompt log):
* Moodle 5.3 LTS — current stable branch, supported until Oct 2029.
* PHP 8.3 — Moodle 5.3 supports PHP 8.3–8.4.
* PostgreSQL 17 — minimum for Moodle 5.3 (`admin/environment.xml`).
* Moodle source is downloaded from the official `moodle/moodle` GitHub tag; no third-party Moodle images.

## Bring the system up from scratch (≈15 minutes)

Requirements: **Docker Desktop** (Windows: with the WSL 2 backend) and **Git** (Git Bash). Ports 80, 443 and 8025 must be free.

```bash
git clone <this repository> gdtd501-moodle
cd gdtd501-moodle
cp .env.example .env            # then edit .env: set DB_PASSWORD and ADMIN_PASSWORD
docker compose up -d --build    # first build takes ~5 minutes
bash scripts/install.sh         # installs Moodle from the CLI + applies site settings (~3 min)
bash scripts/create-users.sh    # 1 manager, 2 teachers, 10 students
```

Open **https://localhost** and log in with `ADMIN_USER` / `ADMIN_PASSWORD`.
The browser warns about the certificate the first time because it was signed by Caddy's local CA. Accept it, or trust the CA:
`docker compose cp caddy:/data/caddy/pki/authorities/local/root.crt .` and import `root.crt` as a trusted root.

Ports 80/443 already in use? Set `HTTP_PORT=8080`, `HTTPS_PORT=8443`, `SITE_HOST=localhost:8443`,
`MOODLE_WWWROOT=https://localhost:8443` in `.env`.

## What `install.sh` / `configure.sh` set

| Setting | Value | Why |
|---|---|---|
| `registerauth` | empty | Self-registration disabled |
| `forcelogin` | on | Course not open to guests until the licence of the package is cleared |
| `enablecompletion`, `enableavailability` | on | Activity completion and access restrictions for the 5E sections |
| `enablebadges` | on | Micro-credential badge |
| `enablewebservices`, `enablemobilewebservice` | on | Test every H5P element in the Moodle mobile app |
| Automated course backups | daily 02:00, keep 7 | Moodle's own course backups (in addition to the full-site backup) |
| H5P content types | downloaded now | Runs `\core\task\h5p_get_content_types_task` instead of waiting a week |
| `smtphosts` (config.php) | `mailpit:1025` | Test SMTP |
| `sslproxy` (config.php) | true | TLS ends at Caddy; Moodle must still produce https:// links |

`admin/cli/install.php` refuses to run if `config.php` exists. Our `config.php` is part of the image and reads
every value from environment variables, so no password ever ends up in a file. That is why the script
uses the CLI sibling `admin/cli/install_database.php`.

## Checks after installation

* Site administration → Notifications: no errors, cron has run.
* Site administration → Server → Environment: all green (PHP 8.3, PostgreSQL 17, all extensions).
* Site administration → H5P → Manage H5P content types: list is filled; Content bank opens.
* Site administration → Server → Email → Test outgoing mail configuration → message appears in Mailpit.
* New users receive their generated passwords by e-mail → Mailpit.

## Backup and restore

```bash
bash scripts/backup-now.sh                        # backup right now -> backups/<stamp>/
# test on a clean system:
docker compose down -v                            # WARNING: deletes the database and moodledata
docker compose up -d --build
bash scripts/restore.sh backups/<stamp>
```

The daily backup runs automatically in the `backup` container. A restore test is required by the
assignment: take a screenshot of the restored course.

## Security checklist

* `.env` is in `.gitignore`; only `.env.example` (with `CHANGE_ME` values) is committed.
* Change the admin password after the first login (Preferences → Change password) if it was shared.
* Self-registration disabled, guest login hidden, `forcelogin` on.
* `$CFG->sslproxy = true` with an `https://` wwwroot.
* `$CFG->preventexecpath = true` (paths to executables cannot be changed from the web).
* nginx hides dot-files, `vendor/`, `composer.json`, `environment.xml`, `db/install.xml` and similar.
* `config.php` and the non-public part of the code are outside nginx's document root.

## Useful commands

```bash
docker compose ps                                   # status of all services
docker compose logs -f php                          # logs of one service
docker compose exec -u www-data php php admin/cli/purge_caches.php
docker compose exec -u www-data php php admin/cli/cfg.php --name=wwwroot
docker compose exec cron tail -f /var/moodledata/cron.log
```
