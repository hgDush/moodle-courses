<?php
// Export the pilot data as anonymised CSV files (participants P01-P10, no names, no e-mails) for the analysis.
//   php /opt/course/pilot/pilot-export.php /opt/course/pilot/data
// Files: grades.csv (gradebook export), h5p_results.csv (H5P reports), quiz_items.csv (quiz responses),
//        completion.csv (activity completion with time stamps), activities.csv (activity -> 5E phase)
require(__DIR__ . '/../lib/common.php');
global $DB;

$out = $argv[1] ?? (__DIR__ . '/data');
@mkdir($out, 0777, true);
$course = gdtd_course();
$modinfo = get_fast_modinfo($course);
$students = array_values($DB->get_records_select('user', "username LIKE 'student%'", null, 'username'));
$pid = [];
foreach ($students as $i => $u) {
    $pid[$u->id] = sprintf('P%02d', $i + 1);
}
$group = fn($uid) => groups_is_member(gdtd_group_id('Blended'), $uid) ? 'Blended' : 'MOOC';

function csv(string $file, array $header, array $rows): void {
    $fh = fopen($file, 'w');
    fputcsv($fh, $header);
    foreach ($rows as $r) {
        fputcsv($fh, $r);
    }
    fclose($fh);
    cli_writeln(basename($file) . ': ' . count($rows) . ' rows');
}

// activity -> phase
$phaseof = [];
$rows = [];
foreach ($modinfo->get_section_info_all() as $sec) {
    if ($sec->component !== 'mod_subsection') {
        continue;
    }
    $phase = preg_replace('/^M3 /', '', $DB->get_field('subsection', 'name', ['id' => $sec->itemid]));
    foreach ($modinfo->get_sections()[$sec->section] ?? [] as $cmid) {
        $cm = $modinfo->get_cm($cmid);
        $phaseof[$cmid] = $phase;
        $rows[] = [$cmid, $phase, $cm->modname, $cm->name, $cm->completion == COMPLETION_TRACKING_AUTOMATIC ? 1 : 0];
    }
}
csv("$out/activities.csv", ['cmid', 'phase', 'type', 'activity', 'has_completion'], $rows);

// gradebook export (final grades, percentage)
$rows = [];
foreach (grade_item::fetch_all(['courseid' => $course->id, 'itemtype' => 'mod']) ?: [] as $gi) {
    foreach ($students as $u) {
        $g = $gi->get_grade($u->id, false);
        $rows[] = [$pid[$u->id], $group($u->id), $gi->itemmodule, $gi->itemname, $gi->grademax,
            $g && $g->finalgrade !== null ? round($g->finalgrade, 2) : ''];
    }
}
csv("$out/grades.csv", ['participant', 'group', 'module', 'item', 'grademax', 'grade'], $rows);

// H5P reports (one row per recorded item)
$sql = "SELECT r.id, a.userid, h.name AS activity, a.duration AS attemptduration, a.timecreated, a.timemodified,
               r.description AS item, r.success, r.rawscore, r.maxscore
          FROM {h5pactivity_attempts_results} r
          JOIN {h5pactivity_attempts} a ON a.id = r.attemptid
          JOIN {h5pactivity} h ON h.id = a.h5pactivityid
         WHERE h.course = ? AND r.interactiontype <> 'compound'";
$rows = [];
foreach ($DB->get_records_sql($sql, [$course->id]) as $r) {
    if (!isset($pid[$r->userid])) {
        continue;
    }
    $rows[] = [$pid[$r->userid], $group($r->userid), $r->activity, $r->item, $r->success, $r->rawscore, $r->maxscore,
        $r->attemptduration, $r->timecreated, $r->timemodified];
}
csv("$out/h5p_results.csv", ['participant', 'group', 'activity', 'item', 'correct', 'score', 'max', 'attempt_seconds',
    'start', 'end'], $rows);

// Quiz item responses (final test)
$sql = "SELECT qa.id, quiza.userid, q.name AS question, qas.fraction, quiza.timestart, quiza.timefinish
          FROM {quiz_attempts} quiza
          JOIN {quiz} quiz ON quiz.id = quiza.quiz
          JOIN {question_attempts} qa ON qa.questionusageid = quiza.uniqueid
          JOIN {question} q ON q.id = qa.questionid
          JOIN {question_attempt_steps} qas ON qas.questionattemptid = qa.id
         WHERE quiz.course = ? AND quiza.state = 'finished'
           AND qas.sequencenumber = (SELECT MAX(s2.sequencenumber) FROM {question_attempt_steps} s2 WHERE s2.questionattemptid = qa.id)";
$rows = [];
foreach ($DB->get_records_sql($sql, [$course->id]) as $r) {
    $rows[] = [$pid[$r->userid], $group($r->userid), $r->question, $r->fraction >= 0.999 ? 1 : 0, $r->timestart, $r->timefinish];
}
csv("$out/quiz_items.csv", ['participant', 'group', 'question', 'correct', 'start', 'end'], $rows);

// Activity completion with time stamps
$rows = [];
foreach ($DB->get_records_select('course_modules_completion', 'completionstate > 0') as $c) {
    if (!isset($pid[$c->userid]) || !isset($phaseof[$c->coursemoduleid])) {
        continue;
    }
    $rows[] = [$pid[$c->userid], $group($c->userid), $c->coursemoduleid, $phaseof[$c->coursemoduleid],
        $modinfo->get_cm($c->coursemoduleid)->name, $c->completionstate, $c->timemodified];
}
csv("$out/completion.csv", ['participant', 'group', 'cmid', 'phase', 'activity', 'state', 'time'], $rows);

// Badge
$rows = [];
foreach ($DB->get_records_sql("SELECT bi.userid, b.name, bi.dateissued FROM {badge_issued} bi JOIN {badge} b ON b.id = bi.badgeid WHERE b.courseid = ?", [$course->id]) as $b) {
    $rows[] = [$pid[$b->userid] ?? '?', $group($b->userid), $b->name, $b->dateissued];
}
csv("$out/badges.csv", ['participant', 'group', 'badge', 'issued'], $rows);
