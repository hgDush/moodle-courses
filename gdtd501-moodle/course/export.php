<?php
// Deliverable 2 + MOOC-1 reuse test:
//   1. course backup .mbz WITHOUT user data  -> /opt/course/export/GDTD-501_course_no-users.mbz
//   2. import of GDTD-501 into a new empty course "MOOC-1 test" (Moodle's import = backup + restore into it)
//   php /opt/course/export.php
require(__DIR__ . '/lib/common.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
global $DB, $USER;

$course = gdtd_course();
$outdir = COURSE_DIR . '/export';
@mkdir($outdir, 0777, true);

// ---------------------------------------------------------------- 1. backup without users
$bc = new backup_controller(backup::TYPE_1COURSE, $course->id, backup::FORMAT_MOODLE, backup::INTERACTIVE_NO,
    backup::MODE_GENERAL, $USER->id);
foreach (['users' => 0, 'anonymize' => 0, 'role_assignments' => 0, 'comments' => 0, 'badges' => 1, 'logs' => 0,
          'grade_histories' => 0, 'groups' => 1, 'contentbankcontent' => 1, 'questionbank' => 1] as $name => $value) {
    if ($bc->get_plan()->setting_exists($name)) {
        $bc->get_plan()->get_setting($name)->set_value($value);
    }
}
$bc->execute_plan();
$file = $bc->get_results()['backup_destination'];
$mbz = "$outdir/GDTD-501_course_no-users.mbz";
$file->copy_content_to($mbz);
$bc->destroy();
cli_writeln("Backup: $mbz (" . round(filesize($mbz) / 1048576, 1) . " MB)");

// ---------------------------------------------------------------- 2. import into an empty course "MOOC-1 test"
if ($old = $DB->get_record('course', ['shortname' => 'MOOC1-TEST'])) {
    delete_course($old, false);
}
$target = gdtd_gen()->create_course(['fullname' => 'MOOC-1 test', 'shortname' => 'MOOC1-TEST', 'format' => 'topics',
    'numsections' => 0, 'enablecompletion' => 1, 'summary' => 'Empty course to test the reuse of Module 3 in MOOC-1.']);
$bc = new backup_controller(backup::TYPE_1COURSE, $course->id, backup::FORMAT_MOODLE, backup::INTERACTIVE_NO,
    backup::MODE_IMPORT, $USER->id);
$bc->execute_plan();
$backupid = $bc->get_backupid();
$bc->destroy();
$rc = new restore_controller($backupid, $target->id, backup::INTERACTIVE_NO, backup::MODE_IMPORT, $USER->id,
    backup::TARGET_EXISTING_ADDING);
$rc->execute_precheck();
$rc->execute_plan();
$rc->destroy();
rebuild_course_cache($target->id, true);
$mi = get_fast_modinfo($target->id);
$counts = [];
foreach ($mi->get_cms() as $cm) {
    $counts[$cm->modname] = ($counts[$cm->modname] ?? 0) + 1;
}
ksort($counts);
cli_writeln("Imported into 'MOOC-1 test' (id {$target->id}): " . json_encode($counts));
cli_writeln("H5P activities: " . ($counts['h5pactivity'] ?? 0) . ", subsections: " . ($counts['subsection'] ?? 0)
    . ", quizzes: " . ($counts['quiz'] ?? 0));
