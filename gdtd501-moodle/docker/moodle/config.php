<?php  // Moodle configuration file - GDTD-501
// Every value comes from environment variables (.env -> docker compose).
// No passwords or keys are stored in this file or in Git.

unset($CFG);
global $CFG;
$CFG = new stdClass();

$CFG->dbtype    = 'pgsql';
$CFG->dblibrary = 'native';
$CFG->dbhost    = getenv('DB_HOST') ?: 'db';
$CFG->dbname    = getenv('DB_NAME') ?: 'moodle';
$CFG->dbuser    = getenv('DB_USER') ?: 'moodle';
$CFG->dbpass    = getenv('DB_PASSWORD') ?: '';
$CFG->prefix    = 'mdl_';
$CFG->dboptions = [
    'dbpersist' => 0,
    'dbport'    => getenv('DB_PORT') ?: 5432,
    'dbsocket'  => '',
];

// Public URL. HTTPS is terminated by Caddy, so Moodle must know it sits behind an SSL proxy.
$CFG->wwwroot   = getenv('MOODLE_WWWROOT') ?: 'https://localhost';
$CFG->sslproxy  = true;

// Moodle 5.1+ routing engine: nginx sends unknown paths to /r.php (see docker/moodle/nginx.conf)
$CFG->routerconfigured = true;

$CFG->dataroot  = getenv('MOODLE_DATAROOT') ?: '/var/moodledata';
$CFG->admin     = 'admin';
$CFG->directorypermissions = 02777;

// Outgoing mail goes to Mailpit (test SMTP) - inbox at http://localhost:8025
$CFG->smtphosts = getenv('SMTP_HOST') ?: 'mailpit:1025';
$CFG->noreplyaddress = getenv('NOREPLY_ADDRESS') ?: 'noreply@gdtd501.local';

// Lock down settings that must not be changed from the web UI
$CFG->preventexecpath = true;

require_once(__DIR__ . '/lib/setup.php'); // Do not edit
