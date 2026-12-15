<?php
// Stage 4 (part 2) - sequential 5E access, gradebook categories, micro-credential badge.
// Run last:  php /opt/course/finalize.php
require(__DIR__ . '/lib/common.php');
require_once($CFG->libdir . '/badgeslib.php');
require_once($CFG->dirroot . '/badges/criteria/award_criteria.php');
global $DB, $USER;

$course = gdtd_course();
$modinfo = get_fast_modinfo($course);
$blended = gdtd_group_id('Blended');
$mooc = gdtd_group_id('MOOC');
$phases = ['1. Introduction', '2. Engage', '3. Explore', '4. Explain', '5. Elaborate', '6. Evaluate', '7. Closing'];

/** Activities with completion in a sub-section: [common, blendedonly, mooconly]. */
function gdtd_phase_cms(course_modinfo $modinfo, int $sectionnum, int $blended, int $mooc): array {
    $out = ['common' => [], 'blended' => [], 'mooc' => []];
    foreach ($modinfo->get_sections()[$sectionnum] ?? [] as $cmid) {
        $cm = $modinfo->get_cm($cmid);
        if ($cm->completion != COMPLETION_TRACKING_AUTOMATIC || $cm->modname === 'subsection') {   // optional (manual) items never block
            continue;
        }
        $avail = $cm->availability ? json_encode(json_decode($cm->availability)) : '';
        if (str_contains($avail, '"type":"group","id":' . $blended)) {
            $out['blended'][] = $cm;
        } else if (str_contains($avail, '"type":"group","id":' . $mooc)) {
            $out['mooc'][] = $cm;
        } else {
            $out['common'][] = $cm;
        }
    }
    return $out;
}

// Teacher-graded assignments (briefs, reflection) do not block the next section - students should not wait
// for marking to continue. They are still required for the badge.
$teachergraded = fn(cm_info $cm) => $cm->modname === 'assign' && (str_contains($cm->name, 'Brief') || str_contains($cm->name, 'Reflection'));
$comp = fn(cm_info $cm) => ['type' => 'completion', 'cm' => (int)$cm->id, 'e' => COMPLETION_COMPLETE];

// ---------------------------------------------------------------- 1. each 5E sub-section opens after the previous one
for ($i = 1; $i < count($phases); $i++) {
    $prevnum = gdtd_subsection_sectionnum($course->id, 'M3 ' . $phases[$i - 1]);
    $num = gdtd_subsection_sectionnum($course->id, 'M3 ' . $phases[$i]);
    $cms = gdtd_phase_cms($modinfo, $prevnum, $blended, $mooc);
    $conds = array_map($comp, array_values(array_filter($cms['common'], fn($cm) => !$teachergraded($cm))));
    $b = array_map($comp, array_values(array_filter($cms['blended'], fn($cm) => !$teachergraded($cm))));
    $m = array_map($comp, array_values(array_filter($cms['mooc'], fn($cm) => !$teachergraded($cm))));
    if ($b || $m) {
        $conds[] = ['op' => '|', 'c' => [
            ['op' => '&', 'c' => array_merge([['type' => 'group', 'id' => $blended]], $b)],
            ['op' => '&', 'c' => array_merge([['type' => 'group', 'id' => $mooc]], $m)],
        ]];
    }
    $tree = $conds ? json_encode(['op' => '&', 'c' => $conds, 'showc' => array_fill(0, count($conds), true)]) : null;
    gdtd_set_availability_section($course->id, $num, $tree);
    cli_writeln("   {$phases[$i]} opens after " . count($conds) . " condition(s) in {$phases[$i - 1]}");
}
gdtd_rebuild();
$modinfo = get_fast_modinfo($course);

// ---------------------------------------------------------------- 2. gradebook: one category per module
$top = grade_category::fetch_course_category($course->id);
$top->aggregation = GRADE_AGGREGATE_WEIGHTED_MEAN;
$top->aggregateonlygraded = 1;
$top->update();
$weights = ['M1' => 15, 'M2' => 15, 'M3' => 10, 'M4' => 15, 'M5' => 15, 'M9' => 15, 'M10' => 15];
$cats = [];
foreach ($weights as $code => $w) {
    $cat = new grade_category(['courseid' => $course->id, 'fullname' => $code . ($code === 'M3' ? ' Digital Transformation and Global Governance' : ' (placeholder until its MPT is available)'),
        'aggregation' => GRADE_AGGREGATE_WEIGHTED_MEAN, 'aggregateonlygraded' => 1], false);
    $cat->insert();
    $item = $cat->load_grade_item();
    $item->aggregationcoef = $w;
    $item->update();
    $cats[$code] = $cat;
}
// M3: only the practical task counts (10% of the course grade, PTDT); the other M3 items are tracked with weight 0.
foreach (grade_item::fetch_all(['courseid' => $course->id, 'itemtype' => 'mod']) ?: [] as $gi) {
    $gi->set_parent($cats['M3']->id);
    $gi->aggregationcoef = str_contains($gi->itemname, 'Comparison Brief') ? 1 : 0;
    $gi->update();
}
grade_regrade_final_grades($course->id);
cli_writeln("   gradebook: 7 module categories (M3 = 10%, others placeholders); M3 counts only the practical task");

// ---------------------------------------------------------------- 3. micro-credential badge
$DB->delete_records('badge', ['courseid' => $course->id, 'name' => 'Digital Transformation and Global Governance']);
$badgeid = $DB->insert_record('badge', (object)[
    'name' => 'Digital Transformation and Global Governance',
    'description' => 'Micro-credential: Digital Transformation and Global Governance confirms the achievement of competence in digital governance analysis. '
        . 'The participant is able to compare how two countries organise digital government using the UN E-Government Development Index and to identify '
        . 'an inclusion risk of digital transformation. Award conditions: passing the final activity, completing the reflection and meeting the '
        . 'rubric/quiz criteria at a minimum of 70%. Level: Intermediate. Workload: 2–3 hours.',
    'timecreated' => time(), 'timemodified' => time(), 'usercreated' => $USER->id, 'usermodified' => $USER->id,
    'issuername' => 'Public University "Kadri Zeka" (UKZ) - AGILE project', 'issuerurl' => $CFG->wwwroot,
    'issuercontact' => $CFG->noreplyaddress, 'expiredate' => null, 'expireperiod' => null,
    'type' => BADGE_TYPE_COURSE, 'courseid' => $course->id,
    'messagesubject' => 'Congratulations! You earned the badge "Digital Transformation and Global Governance"',
    'message' => '<p>You have completed Module 3 (MOOC1-M3) and earned the micro-credential badge %badgename%.</p>',
    'attachment' => 1, 'notification' => 0, 'status' => BADGE_STATUS_INACTIVE, 'version' => '1.0', 'language' => 'en',
    'imagecaption' => 'Badge Digital Transformation and Global Governance (image drawn by the team, not AI-generated)',
]);
$badge = new badge($badgeid);
badges_process_badge_image($badge, (function () {
    $tmp = make_request_directory() . '/badge.png';
    copy(COURSE_DIR . '/assets/badge.png', $tmp);
    return $tmp;
})());

// Conditions (MPT section 11): all mandatory 5E activities (not the Blended-only ones), final test >= 70%,
// MOOC brief >= 70% on the rubric, reflection = Pass. The last three use "completion with pass grade".
$params = ['agg' => BADGE_CRITERIA_AGGREGATION_ALL];
$names = [];
foreach (['2. Engage', '3. Explore', '4. Explain', '5. Elaborate', '6. Evaluate'] as $ph) {
    $cms = gdtd_phase_cms($modinfo, gdtd_subsection_sectionnum($course->id, 'M3 ' . $ph), $blended, $mooc);
    foreach (array_merge($cms['common'], $cms['mooc']) as $cm) {
        $params['module_' . $cm->id] = $cm->id;
        $names[] = $cm->name;
    }
}
award_criteria::build(['criteriatype' => BADGE_CRITERIA_TYPE_OVERALL, 'badgeid' => $badgeid])->save(['agg' => BADGE_CRITERIA_AGGREGATION_ALL]);
award_criteria::build(['criteriatype' => BADGE_CRITERIA_TYPE_ACTIVITY, 'badgeid' => $badgeid])->save($params);
$badge = new badge($badgeid);
$badge->set_status(BADGE_STATUS_ACTIVE);
cli_writeln("   badge active; activity criteria (" . count($names) . "): " . implode(' | ', $names));
cli_writeln("Finalize done.");
