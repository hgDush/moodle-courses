<?php
// Shared helpers for the GDTD-501 build scripts (run inside the php container with admin/cli rights).
// Usage pattern:  php /opt/course/build-course.php

define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/group/lib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->libdir . '/grade/grade_category.php');
require_once($CFG->libdir . '/grade/grade_item.php');

\core\session\manager::set_user(get_admin());
raise_memory_limit(MEMORY_HUGE);
core_php_time_limit::raise();

const GDTD_SHORTNAME = 'GDTD-501';
const COURSE_DIR = '/opt/course';

/** Credits that must appear on the course page and in every H5P element. */
function gdtd_credit_html(): string {
    return '<p class="small text-muted">Content: Module 3 package <em>Digital Transformation and Global Governance</em> by '
        . 'Prof. Dr. Dukagjin Leka and Dr. Sc. Berat Dermaku (eTextbook chapter: Selim Daku, Dukagjin Leka &amp; Refik Ramadani), '
        . 'Public University "Kadri Zeka" (UKZ), AGILE project &ndash; Twin Green &amp; Digital Transition. '
        . 'Licence of the package to be confirmed with the lecturer; the course is not open to guests until then.</p>';
}

function gdtd_gen(): testing_data_generator {
    static $gen = null;
    if ($gen === null) {
        $gen = new testing_data_generator();
    }
    return $gen;
}

function gdtd_course(): stdClass {
    global $DB;
    return $DB->get_record('course', ['shortname' => GDTD_SHORTNAME], '*', MUST_EXIST);
}

/** Section number of a subsection's delegated section. */
function gdtd_subsection_sectionnum(int $courseid, string $name): int {
    global $DB;
    $sql = "SELECT cs.section FROM {course_sections} cs
              JOIN {subsection} s ON s.id = cs.itemid AND cs.component = 'mod_subsection'
             WHERE s.course = :c AND s.name = :n";
    return (int)$DB->get_field_sql($sql, ['c' => $courseid, 'n' => $name], MUST_EXIST);
}

/** Create an activity. $section = section number. Returns the instance with ->cmid. */
function gdtd_mod(string $modname, int $section, array $fields, array $options = []): stdClass {
    $course = gdtd_course();
    $record = array_merge(['course' => $course->id, 'section' => $section, 'introformat' => FORMAT_HTML,
        'showdescription' => 1], $fields);
    $instance = gdtd_gen()->create_module($modname, $record, $options);
    cli_writeln("   + {$modname}: {$record['name']} (cmid {$instance->cmid})");
    return $instance;
}

function gdtd_cmid_by_name(string $name): int {
    global $DB;
    $course = gdtd_course();
    $modinfo = get_fast_modinfo($course);
    foreach ($modinfo->get_cms() as $cm) {
        if ($cm->name === $name) {
            return (int)$cm->id;
        }
    }
    throw new moodle_exception("Activity not found: $name");
}

function gdtd_group_id(string $name): int {
    global $DB;
    return (int)$DB->get_field('groups', 'id', ['courseid' => gdtd_course()->id, 'name' => $name], MUST_EXIST);
}

/** Availability JSON: only members of one group see (and can use) the activity. */
function gdtd_only_group(string $groupname): string {
    return json_encode(['op' => '&', 'c' => [['type' => 'group', 'id' => gdtd_group_id($groupname)]], 'showc' => [false]]);
}

function gdtd_set_availability_cm(int $cmid, ?string $json): void {
    global $DB;
    $DB->set_field('course_modules', 'availability', $json, ['id' => $cmid]);
}

function gdtd_set_availability_section(int $courseid, int $sectionnum, ?string $json): void {
    global $DB;
    $DB->set_field('course_sections', 'availability', $json, ['course' => $courseid, 'section' => $sectionnum]);
}

function gdtd_rebuild(): void {
    rebuild_course_cache(gdtd_course()->id, true);
}
