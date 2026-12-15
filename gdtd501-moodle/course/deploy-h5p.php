<?php
// Stage 3 - load the 12 H5P packages: validate, store in the course Content bank, add as H5P activities.
// Run after build-course.php:  php /opt/course/deploy-h5p.php
require(__DIR__ . '/lib/common.php');
global $DB, $USER;

use core_h5p\factory;
use core_h5p\helper;

$course = gdtd_course();
$coursecontext = context_course::instance($course->id);
$elements = json_decode(file_get_contents(COURSE_DIR . '/h5p/elements.json'), true);
$factory = new factory();
$fs = get_file_storage();
$cb = new \core_contentbank\contentbank();

// Remove earlier copies (re-runnable)
foreach ($cb->search_contents('', $coursecontext->id) as $old) {
    if ($old->get_content_type() === 'contenttype_h5p') {
        $old->get_content_type_instance()->delete_content($old);
    }
}

$display = helper::get_display_options($factory->get_core(), (object)['export' => 1, 'embed' => 0, 'copyright' => 1]);
$errors = 0;
foreach ($elements as $el) {
    $path = COURSE_DIR . '/h5p/' . $el['file'];
    $section = gdtd_subsection_sectionnum($course->id, 'M3 ' . $el['section']);

    // 1. Content bank copy (reusable in MOOC-1 and package C6)
    $draft = file_get_unused_draft_itemid();
    $usercontext = context_user::instance($USER->id);
    $file = $fs->create_file_from_pathname(['contextid' => $usercontext->id, 'component' => 'user', 'filearea' => 'draft',
        'itemid' => $draft, 'filepath' => '/', 'filename' => $el['file']], $path);
    $cbcontent = $cb->create_content_from_file($coursecontext, $USER->id, $file);
    $cbcontent->set_name($el['title']);

    // 2. H5P activity (gradebook + completion)
    $draft2 = file_get_unused_draft_itemid();
    $fs->create_file_from_pathname(['contextid' => $usercontext->id, 'component' => 'user', 'filearea' => 'draft',
        'itemid' => $draft2, 'filepath' => '/', 'filename' => $el['file']], $path);
    $intro = '<p><strong>About ' . (int)$el['minutes'] . ' minutes.</strong>'
        . (!empty($el['optional']) ? ' <em>Optional deepening: not required to complete the module (MOOC); required reading for the Blended seminar.</em>' : '')
        . '</p><p><strong>Source in the package:</strong> ' . s($el['source']) . '</p>'
        . ($el['gender'] ? '<p><span class="badge bg-info text-dark">Gender lens</span></p>' : '')
        . gdtd_credit_html();
    $fields = ['name' => $el['title'], 'intro' => $intro, 'packagefile' => $draft2, 'displayoptions' => $display,
        'completion' => COMPLETION_TRACKING_AUTOMATIC];
    if (!empty($el['optional'])) {
        $fields['completion'] = COMPLETION_TRACKING_MANUAL;    // learners may tick it themselves
        $fields += ['enabletracking' => 1, 'grade' => 100, 'grademethod' => 1];
    } else if ($el['graded']) {
        $fields += ['enabletracking' => 1, 'grade' => 100, 'grademethod' => 1 /* highest attempt */, 'completionusegrade' => 1];
    } else {
        // not graded, but answers are still recorded (H5P report) for the pilot analysis
        $fields += ['enabletracking' => 1, 'grade' => 0, 'completionview' => 1];
    }
    $inst = gdtd_mod('h5pactivity', $section, $fields);

    // 3. Deploy now with Moodle's H5P validator (instead of on first view) and report problems
    $cmctx = context_module::instance($inst->cmid);
    $pkg = current($fs->get_area_files($cmctx->id, 'mod_h5pactivity', 'package', 0, 'id', false));
    $h5pid = helper::save_h5p($factory, $pkg, (object)['frame' => 1, 'export' => 1, 'embed' => 0, 'copyright' => 1]);
    $msgs = array_merge($factory->get_framework()->getMessages('error'), $factory->get_framework()->getMessages('info'));
    if (!$h5pid) {
        $errors++;
        cli_writeln("     !! INVALID: " . json_encode($msgs));
    } else {
        cli_writeln("     ok, deployed as h5p id {$h5pid}" . ($msgs ? ' - ' . json_encode($msgs) : ''));
    }
}
gdtd_rebuild();
cli_writeln(count($elements) . " H5P elements processed, {$errors} invalid.");
exit($errors ? 1 : 0);
