<?php
// PILOT (SIMULATED) - 10 test students work through Module 3: 5 Blended (student01-05), 5 MOOC (student06-10).
// Behaviour is generated with a fixed random seed from simple, documented assumptions (see PROFILE below),
// so the run is reproducible. All data are SIMULATED and labelled as such in the report.
//   php /opt/course/pilot/pilot-simulate.php
require(__DIR__ . '/../lib/common.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');
require_once($CFG->dirroot . '/mod/choice/lib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/grade/grading/lib.php');
require_once($CFG->libdir . '/badgeslib.php');
global $DB, $USER;

use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;

mt_srand(20261215);
$course = gdtd_course();
$modinfo = get_fast_modinfo($course);
$completion = new completion_info($course);
$teacher = $DB->get_record('user', ['username' => 'teacher1']);
$gen = gdtd_gen();
$h5pgen = $gen->get_plugin_generator('mod_h5pactivity');
$assigngen = $gen->get_plugin_generator('mod_assign');
$forumgen = $gen->get_plugin_generator('mod_forum');

// ------------------------------------------------------------------ assumptions
// Probability that a student answers an item correctly (before the per-student ability shift).
$P = [
    'Q1' => .85, 'Q2' => .70, 'Q3' => .60, 'Q4' => .90, 'Q5' => .97, 'Q6' => .80, 'Q7' => .55,
    'Q8' => .90, 'Q9' => .55, 'Q10' => .85, 'Q11' => .90, 'Q12' => .80, 'Q13' => .98, 'Q14' => .25, 'Q15' => .60,
    // drag and drop items and other H5P items
    'DnD levels: Services re-use data the state already holds (once-only)' => .25,
    'DnD levels: Visa fees paid by card in the online application' => .55,
    'DnD levels: other items' => .85,
    'DnD actors: ITU' => .45, 'DnD actors: other items' => .85,
    'Sort: OECD 2014 / UN Roadmap 2020 order' => .45, 'Sort: other positions' => .85,
    'Blanks: 20 million ICT specialists' => .40, 'Blanks: other gaps' => .85,
    'Book: check questions' => .80, 'Slides: check questions' => .80,
];
// Where some students stop (drop-out) - which 5E phase they do not finish.
$PROFILE = [
    'student01' => ['ability' => .05, 'stop' => null, 'speed' => 1.0],
    'student02' => ['ability' => .00, 'stop' => null, 'speed' => 1.2],
    'student03' => ['ability' => .10, 'stop' => null, 'speed' => 0.9],
    'student04' => ['ability' => -.10, 'stop' => '4. Explain', 'speed' => 1.3],
    'student05' => ['ability' => .00, 'stop' => null, 'speed' => 1.1],
    'student06' => ['ability' => .05, 'stop' => null, 'speed' => 1.0],
    'student07' => ['ability' => -.05, 'stop' => '6. Evaluate', 'speed' => 1.4],
    'student08' => ['ability' => .10, 'stop' => null, 'speed' => 0.8],
    'student09' => ['ability' => -.15, 'stop' => '4. Explain', 'speed' => 1.5],
    'student10' => ['ability' => .00, 'stop' => null, 'speed' => 1.1],
];
// Minutes a typical learner spends on each activity (MOOC timing; blended in-class items extra).
$MINUTES = ['page' => 5, 'feedback' => 3, 'forum' => 6, 'choice' => 2, 'resource' => 4, 'assign' => 0, 'quiz' => 15,
    'Engage' => 8, 'cards' => 8, 'DnD levels' => 6, 'portals' => 6, 'slides' => 25, 'sort' => 4, 'DnD actors' => 5,
    'hotspots' => 6, 'blanks' => 4, 'checkpoint' => 8, 'book' => 45, 'branching' => 10,
    'brief MOOC' => 90, 'brief Blended' => 200, 'pairs' => 30, 'debate' => 30, 'reflection' => 5];

function correct(string $item, float $ability, array $P): bool {
    $p = min(.99, max(.02, ($P[$item] ?? .8) + $ability));
    return mt_rand() / mt_getrandmax() < $p;
}

$clock = [];  // simulated time per student
function tick(int $uid, float $minutes, float $speed): int {
    global $clock;
    $clock[$uid] = ($clock[$uid] ?? strtotime('2026-12-14 09:00')) + (int)round($minutes * 60 * $speed * (0.8 + mt_rand(0, 40) / 100));
    return $clock[$uid];
}
function mark(cm_info $cm, int $uid, int $time): void {
    global $DB, $completion;
    if ($cm->completionview) {
        $completion->set_module_viewed($cm, $uid);
    }
    $completion->update_state($cm, COMPLETION_UNKNOWN, $uid);
    $DB->set_field('course_modules_completion', 'timemodified', $time, ['coursemoduleid' => $cm->id, 'userid' => $uid]);
}
function cm(string $name): cm_info {
    global $modinfo;
    return $modinfo->get_cm(gdtd_cmid_by_name($name));
}
/** One H5P attempt: overall score + one result row per item (description = item name). */
function h5p(cm_info $cm, int $uid, array $items, int $time, int $seconds, bool $scored = true): void {
    global $DB, $h5pgen;
    $raw = count(array_filter($items));
    $max = count($items);
    $h5pgen->create_attempt(['h5pactivityid' => $cm->instance, 'userid' => $uid, 'rawscore' => $scored ? $raw : 0,
        'maxscore' => $scored ? $max : 0, 'duration' => $seconds, 'completion' => 1, 'success' => $raw == $max ? 1 : 0,
        'interactiontype' => 'compound']);
    $attempt = $DB->get_record('h5pactivity_attempts', ['h5pactivityid' => $cm->instance, 'userid' => $uid, 'attempt' => 1]);
    $DB->set_field('h5pactivity_attempts', 'timecreated', $time - $seconds, ['id' => $attempt->id]);
    $DB->set_field('h5pactivity_attempts', 'timemodified', $time, ['id' => $attempt->id]);
    foreach ($items as $desc => $ok) {
        $DB->insert_record('h5pactivity_attempts_results', (object)['attemptid' => $attempt->id, 'subcontent' => md5($desc),
            'timecreated' => $time, 'interactiontype' => 'choice', 'description' => $desc, 'correctpattern' => '',
            'response' => $ok ? 'correct' : 'incorrect', 'additionals' => '', 'rawscore' => (int)$ok, 'maxscore' => 1,
            'duration' => (int)($seconds / max(1, $max)), 'completion' => 1, 'success' => (int)$ok]);
    }
}

$phases = ['1. Introduction', '2. Engage', '3. Explore', '4. Explain', '5. Elaborate', '6. Evaluate', '7. Closing'];
$students = $DB->get_records_select('user', "username LIKE 'student%'", null, 'username');
$quizcm = cm('Final test: Digital Transformation, Frameworks & Indicators');
$summary = [];

foreach ($students as $u) {
    $pr = $PROFILE[$u->username];
    $a = $pr['ability'];
    $sp = $pr['speed'];
    $isblended = groups_is_member(gdtd_group_id('Blended'), $u->id);
    \core\session\manager::set_user($u);
    $done = [];
    foreach ($phases as $ph) {
        if ($pr['stop'] === $ph) {
            // starts the phase but leaves before finishing it
            if ($ph === '4. Explain') {
                $t = tick($u->id, $MINUTES['resource'], $sp); mark(cm('Lecture slides (PDF, 24 slides)'), $u->id, $t);
                $t = tick($u->id, $MINUTES['slides'], $sp);
                h5p(cm('Explain: Interactive lecture (24 slides)'), $u->id, ['Slide 6 check (Q4)' => correct('Slides: check questions', $a, $P),
                    'Slide 9 check (Q6)' => correct('Slides: check questions', $a, $P)], $t, (int)(25 * 60 * $sp));
                mark(cm('Explain: Interactive lecture (24 slides)'), $u->id, $t);
            }
            if ($ph === '6. Evaluate') {
                tick($u->id, 3, $sp);
            }
            $done[] = "stopped in $ph";
            break;
        }
        switch ($ph) {
            case '1. Introduction':
                $t = tick($u->id, $MINUTES['page'], $sp); mark(cm('Welcome to Module 3: goal, outcome and completion'), $u->id, $t);
                $fbcm = cm('Expectations survey');
                $DB->insert_record('feedback_completed', (object)['feedback' => $fbcm->instance, 'userid' => $u->id,
                    'timemodified' => $t, 'random_response' => 0, 'anonymous_response' => 1, 'courseid' => 0]);
                $t = tick($u->id, $MINUTES['feedback'], $sp); mark($fbcm, $u->id, $t);
                break;
            case '2. Engage':
                $t = tick($u->id, $MINUTES['Engage'], $sp);
                h5p(cm('Engage: What is digital governance? (warm-up)'), $u->id,
                    ['Q1' => correct('Q1', $a, $P), 'Q2' => correct('Q2', $a, $P), 'Q3' => correct('Q3', $a, $P)], $t, (int)(8 * 60 * $sp));
                mark(cm('Engage: What is digital governance? (warm-up)'), $u->id, $t);
                $fcm = cm('Opening question: which public service did you last use online?');
                $disc = $DB->get_record('forum_discussions', ['forum' => $fcm->instance], '*', IGNORE_MULTIPLE);
                $forumgen->create_post(['discussion' => $disc->id, 'parent' => $disc->firstpost, 'userid' => $u->id,
                    'message' => '[Simulated pilot answer] I renewed a document online; the ministry and the state portal made it possible.']);
                $t = tick($u->id, $MINUTES['forum'], $sp); mark($fcm, $u->id, $t);
                break;
            case '3. Explore':
                $ccm = cm('Association cloud: digital governance');
                $opts = array_keys($DB->get_records('choice_options', ['choiceid' => $ccm->instance]));
                shuffle($opts);
                $choice = $DB->get_record('choice', ['id' => $ccm->instance]);
                choice_user_submit_response(array_slice($opts, 0, mt_rand(3, 5)), $choice, $u->id, $course, $ccm);
                $t = tick($u->id, $MINUTES['choice'], $sp); mark($ccm, $u->id, $t);
                $t = tick($u->id, $MINUTES['cards'], $sp);
                h5p(cm('Explore: 8 concept cards'), $u->id, ['Cards viewed' => true], $t, (int)(8 * 60 * $sp), false);
                mark(cm('Explore: 8 concept cards'), $u->id, $t);
                $t = tick($u->id, $MINUTES['DnD levels'], $sp);
                $items = ['DnD levels: Scanning paper visa forms into PDF files' => correct('DnD levels: other items', $a, $P),
                    'DnD levels: Digitising the ministry\'s paper archives' => correct('DnD levels: other items', $a, $P),
                    'DnD levels: Online visa application processed digitally' => correct('DnD levels: other items', $a, $P),
                    'DnD levels: Consular appointments booked online with status tracking' => correct('DnD levels: other items', $a, $P),
                    'DnD levels: Visa fees paid by card in the online application' => correct('DnD levels: Visa fees paid by card in the online application', $a, $P),
                    'DnD levels: Ministry redesigns all consular services as one platform' => correct('DnD levels: other items', $a, $P),
                    'DnD levels: Services re-use data the state already holds (once-only)' => correct('DnD levels: Services re-use data the state already holds (once-only)', $a, $P)];
                h5p(cm('Explore: Three levels of change in consular services'), $u->id, $items, $t, (int)(6 * 60 * $sp));
                mark(cm('Explore: Three levels of change in consular services'), $u->id, $t);
                $t = tick($u->id, $MINUTES['portals'], $sp);
                h5p(cm('Explore: Two e-government portals - Estonia and Kosovo'), $u->id, ['Portals compared' => true], $t, (int)(6 * 60 * $sp), false);
                mark(cm('Explore: Two e-government portals - Estonia and Kosovo'), $u->id, $t);
                break;
            case '4. Explain':
                $t = tick($u->id, $MINUTES['resource'], $sp); mark(cm('Lecture slides (PDF, 24 slides)'), $u->id, $t);
                $t = tick($u->id, $MINUTES['slides'], $sp);
                h5p(cm('Explain: Interactive lecture (24 slides)'), $u->id, [
                    'Slide 6 check (Q4)' => correct('Slides: check questions', $a, $P), 'Slide 9 check (Q6)' => correct('Slides: check questions', $a, $P),
                    'Slide 10 check (Q2)' => correct('Q2', $a, $P), 'Slide 15 check (EGDI limits)' => correct('Slides: check questions', $a, $P),
                    'Slide 16 check (Q3)' => correct('Q3', $a, $P)], $t, (int)(25 * 60 * $sp));
                mark(cm('Explain: Interactive lecture (24 slides)'), $u->id, $t);
                $t = tick($u->id, $MINUTES['sort'], $sp);
                $oecd = correct('Sort: OECD 2014 / UN Roadmap 2020 order', $a, $P);
                h5p(cm('Explain: Milestones of global digital governance'), $u->id, ['Sort: WSIS position' => correct('Sort: other positions', $a, $P),
                    'Sort: first IGF position' => correct('Sort: other positions', $a, $P), 'Sort: OECD Recommendation position' => $oecd,
                    'Sort: UN Roadmap position' => $oecd, 'Sort: Global Digital Compact position' => correct('Sort: other positions', $a, $P)], $t, (int)(4 * 60 * $sp));
                mark(cm('Explain: Milestones of global digital governance'), $u->id, $t);
                $t = tick($u->id, $MINUTES['DnD actors'], $sp);
                h5p(cm('Explain: Who governs the digital domain? Actor map'), $u->id, ['DnD actors: IGF' => correct('DnD actors: other items', $a, $P),
                    'DnD actors: Technical bodies' => correct('DnD actors: other items', $a, $P), 'DnD actors: ITU' => correct('DnD actors: ITU', $a, $P),
                    'DnD actors: UN General Assembly resolutions' => correct('DnD actors: other items', $a, $P),
                    'DnD actors: Global Digital Compact' => correct('DnD actors: other items', $a, $P)], $t, (int)(5 * 60 * $sp));
                mark(cm('Explain: Who governs the digital domain? Actor map'), $u->id, $t);
                $t = tick($u->id, $MINUTES['hotspots'], $sp);
                h5p(cm('Explain: The EGDI and its limits'), $u->id, ['Hotspots opened' => true], $t, (int)(6 * 60 * $sp), false);
                mark(cm('Explain: The EGDI and its limits'), $u->id, $t);
                $t = tick($u->id, $MINUTES['blanks'], $sp);
                h5p(cm('Explain: EU Digital Decade targets'), $u->id, ['Blanks: 80% basic digital skills' => correct('Blanks: other gaps', $a, $P),
                    'Blanks: 20 million ICT specialists' => correct('Blanks: 20 million ICT specialists', $a, $P),
                    'Blanks: women' => correct('Blanks: other gaps', $a, $P), 'Blanks: 100% key public services' => correct('Blanks: other gaps', $a, $P)], $t, (int)(4 * 60 * $sp));
                mark(cm('Explain: EU Digital Decade targets'), $u->id, $t);
                $t = tick($u->id, $MINUTES['checkpoint'], $sp);
                h5p(cm('Explain: Checkpoint (Q4-Q7)'), $u->id, ['Q4' => correct('Q4', $a, $P), 'Q5' => correct('Q5', $a, $P),
                    'Q6' => correct('Q6', $a, $P), 'Q7' => correct('Q7', $a, $P)], $t, (int)(8 * 60 * $sp));
                mark(cm('Explain: Checkpoint (Q4-Q7)'), $u->id, $t);
                $t = tick($u->id, $MINUTES['book'], $sp);
                $book = [];
                foreach (['1.2.1', '1.2.2', '1.2.3', '1.2.4', '1.2.5', '1.3', '1.4'] as $sec) {
                    $book["Book check $sec"] = correct('Book: check questions', $a, $P);
                }
                h5p(cm('Explain: eTextbook chapter - Digital Transformation and Global Governance'), $u->id, $book, $t, (int)(45 * 60 * $sp));
                mark(cm('Explain: eTextbook chapter - Digital Transformation and Global Governance'), $u->id, $t);
                break;
            case '5. Elaborate':
                $t = tick($u->id, $MINUTES['branching'], $sp);
                $good = correct('Q12', $a, $P);
                h5p(cm('Elaborate: Digital by default - who is left out?'), $u->id, ['Branching: inclusive path chosen' => $good], $t, (int)(10 * 60 * $sp));
                $DB->set_field('h5pactivity_attempts', 'rawscore', $good ? 10 : 5, ['h5pactivityid' => cm('Elaborate: Digital by default - who is left out?')->instance, 'userid' => $u->id]);
                $DB->set_field('h5pactivity_attempts', 'maxscore', 10, ['h5pactivityid' => cm('Elaborate: Digital by default - who is left out?')->instance, 'userid' => $u->id]);
                h5pactivity_update_grades($DB->get_record('h5pactivity', ['id' => cm('Elaborate: Digital by default - who is left out?')->instance]), $u->id);
                mark(cm('Elaborate: Digital by default - who is left out?'), $u->id, $t);
                $briefname = $isblended ? 'Practical task: Digital Governance Comparison Brief (Blended)' : 'Practical task: Digital Governance Comparison Brief (MOOC variant)';
                $bcm = cm($briefname);
                $assigngen->create_submission(['userid' => $u->id, 'cmid' => $bcm->id,
                    'file' => 'mod/assign/feedback/editpdf/tests/fixtures/submission.pdf']);
                $t = tick($u->id, $isblended ? $MINUTES['brief Blended'] : $MINUTES['brief MOOC'], $sp);
                $DB->set_field('assign_submission', 'status', 'submitted', ['assignment' => $bcm->instance, 'userid' => $u->id]);
                $DB->set_field('assign_submission', 'timemodified', $t, ['assignment' => $bcm->instance, 'userid' => $u->id]);
                if ($isblended) {
                    $pcm = cm('In class: guided data exercise (pairs)');
                    $assigngen->create_submission(['userid' => $u->id, 'cmid' => $pcm->id,
                        'onlinetext' => '[Simulated] 1. Largest gap: TII. 2. Linked to digital public infrastructure. 3. Kosovo not in EGDI.']);
                    $DB->set_field('assign_submission', 'status', 'submitted', ['assignment' => $pcm->instance, 'userid' => $u->id]);
                    $t = tick($u->id, $MINUTES['pairs'], 1); mark($pcm, $u->id, $t);
                    $dcm = cm('In class: structured debate');
                    $forumgen->create_discussion(['course' => $course->id, 'forum' => $dcm->instance, 'userid' => $u->id,
                        'groupid' => (int)$DB->get_field_sql("SELECT g.id FROM {groups} g JOIN {groups_members} m ON m.groupid = g.id WHERE g.courseid = ? AND m.userid = ? AND g.name LIKE 'Debate%'", [$course->id, $u->id]),
                        'name' => 'Opening argument', 'message' => '[Simulated pilot post] Our group argues ...']);
                    $t = tick($u->id, $MINUTES['debate'], 1); mark($dcm, $u->id, $t);
                }
                break;
            case '6. Evaluate':
                // final test
                \core\session\manager::set_user($u);
                $quizobj = quiz_settings::create($quizcm->instance, $u->id);
                $t0 = tick($u->id, 1, $sp);
                $attempt = quiz_prepare_and_start_new_attempt($quizobj, 1, null, false, [], [], $u->id);
                $attemptobj = quiz_attempt::create($attempt->id);
                $responses = [];
                foreach ($attemptobj->get_slots() as $slot) {
                    $q = $attemptobj->get_question_attempt($slot)->get_question();
                    $qname = 'Q' . (int)substr($q->name, 1);
                    // simulated responses for multiple choice are given as the answer TEXT (not its position)
                    $right = $wrong = [];
                    foreach ($q->answers as $ans) {
                        if ($ans->fraction >= 0.999) {
                            $right[] = $ans->answer;
                        } else {
                            $wrong[] = $ans->answer;
                        }
                    }
                    $responses[$slot] = ['answer' => correct($qname, $a, $P) ? $right[0] : $wrong[mt_rand(0, count($wrong) - 1)]];
                }
                $t = tick($u->id, $MINUTES['quiz'], $sp);
                $attemptobj->process_submitted_actions($t, false, $responses);
                $attemptobj = quiz_attempt::create($attempt->id);
                $attemptobj->process_submit($t, false);
                $attemptobj->process_grade_submission($t);
                $DB->set_field('quiz_attempts', 'timestart', $t0, ['id' => $attempt->id]);
                mark($quizcm, $u->id, $t);
                // reflection
                $rcm = cm('Reflection: transfer to your own country');
                $assigngen->create_submission(['userid' => $u->id, 'cmid' => $rcm->id,
                    'onlinetext' => '[Simulated] Consular appointments for the diaspora; older people without smartphones; keep an assisted phone line.']);
                $DB->set_field('assign_submission', 'status', 'submitted', ['assignment' => $rcm->instance, 'userid' => $u->id]);
                $t = tick($u->id, $MINUTES['reflection'], $sp);
                break;
            case '7. Closing':
                $rf = cm('Results form');
                $DB->insert_record('feedback_completed', (object)['feedback' => $rf->instance, 'userid' => $u->id,
                    'timemodified' => tick($u->id, 2, $sp), 'random_response' => 0, 'anonymous_response' => 1, 'courseid' => 0]);
                mark($rf, $u->id, $clock[$u->id]);
                $t = tick($u->id, 2, $sp); mark(cm('Micro-credential: Digital Transformation and Global Governance'), $u->id, $t);
                break;
        }
        $done[] = $ph;
    }
    $summary[$u->username] = end($done);
}

// ------------------------------------------------------------------ teacher marking (rubric + pass/fail)
\core\session\manager::set_user($teacher);
function rubric_grade(cm_info $cm, int $uid, array $levelidx): void {
    global $DB, $USER;
    $context = context_module::instance($cm->id);
    $assign = new assign($context, $cm, $cm->get_course());
    $controller = get_grading_manager($context, 'mod_assign', 'submissions')->get_controller('rubric');
    $controller->set_grade_range(make_grades_menu($assign->get_instance()->grade), true);   // the grading form does this in the UI
    $def = $controller->get_definition();
    $grade = $assign->get_user_grade($uid, true);
    $instance = $controller->get_or_create_instance(0, $USER->id, $grade->id);
    $data = ['criteria' => []];
    $i = 0;
    foreach ($def->rubric_criteria as $critid => $crit) {
        $levels = array_values($crit['levels']);
        usort($levels, fn($x, $y) => $x['score'] <=> $y['score']);   // 0 insufficient .. 3 excellent
        $data['criteria'][$critid] = ['levelid' => $levels[$levelidx[$i++] ?? 2]['id'], 'remark' => '[Simulated marking]'];
    }
    $final = $instance->submit_and_get_grade($data, $grade->id);
    $grade->grade = $final;
    $grade->grader = $USER->id;
    $assign->update_grade($grade);
}
$scale = (int)$DB->get_field('scale', 'id', ['name' => 'GDTD Pass / Fail']);
foreach ($students as $u) {
    $isblended = groups_is_member(gdtd_group_id('Blended'), $u->id);
    $bcm = cm($isblended ? 'Practical task: Digital Governance Comparison Brief (Blended)' : 'Practical task: Digital Governance Comparison Brief (MOOC variant)');
    if ($DB->record_exists('assign_submission', ['assignment' => $bcm->instance, 'userid' => $u->id, 'status' => 'submitted'])) {
        $lv = [];
        foreach ($isblended ? range(1, 6) : range(1, 3) as $c) {
            $lv[] = mt_rand(1, 10) <= 7 ? 2 : (mt_rand(0, 1) ? 3 : 1);     // mostly "Good"
        }
        rubric_grade($bcm, $u->id, $lv);
        $completion->update_state($bcm, COMPLETION_UNKNOWN, $u->id);
    }
    $rcm = cm('Reflection: transfer to your own country');
    if ($DB->record_exists('assign_submission', ['assignment' => $rcm->instance, 'userid' => $u->id, 'status' => 'submitted'])) {
        $assign = new assign(context_module::instance($rcm->id), $rcm, $course);
        $g = $assign->get_user_grade($u->id, true);
        $g->grade = mt_rand(1, 10) <= 9 ? 2 : 1;    // 2 = Pass
        $g->grader = $USER->id;
        $assign->update_grade($g);
        $completion->update_state($rcm, COMPLETION_UNKNOWN, $u->id);
    }
}

// ------------------------------------------------------------------ badge review (normally done by cron/events)
\core\session\manager::set_user(get_admin());
foreach ($DB->get_records('badge', ['courseid' => $course->id]) as $b) {
    $badge = new badge($b->id);
    $n = $badge->review_all_criteria();
    cli_writeln("Badge '{$badge->name}': awarded to {$n} user(s)");
}
foreach ($summary as $user => $last) {
    cli_writeln(sprintf("  %-10s last phase: %s", $user, $last));
}
cli_writeln("Pilot simulation done (SIMULATED DATA).");
