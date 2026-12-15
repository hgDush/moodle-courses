<?php
// Stage 4 (part 1) - question bank import (GIFT), final test, PTDT rubric on both briefs.
// Run after build-course.php:  php /opt/course/build-assessment.php
require(__DIR__ . '/lib/common.php');
require_once($CFG->dirroot . '/question/format.php');
require_once($CFG->dirroot . '/question/format/gift/format.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/grade/grading/lib.php');
global $DB;

use core_question\local\bank\question_bank_helper;
use core_question\local\bank\condition;
use mod_quiz\quiz_settings;

$course = gdtd_course();

// ---------------------------------------------------------------- 1. question bank (Moodle 5: a mod_qbank instance)
$qbank = question_bank_helper::create_default_open_instance($course, 'GDTD-501 M3 question bank (DRAFT v0.1)');
$qbcontext = context_module::instance($qbank->id);
cli_writeln("Question bank cmid {$qbank->id}");

$giftfile = COURSE_DIR . '/M3_QuestionBank.gift';
$qformat = new qformat_gift();
$qformat->setCategory(question_get_default_category($qbcontext->id, true));
$qformat->setContexts([$qbcontext]);
$qformat->setCourse($course);
$qformat->setFilename($giftfile);
$qformat->setRealfilename(basename($giftfile));
$qformat->setMatchgrades('error');
$qformat->setCatfromfile(true);
$qformat->setContextfromfile(false);
$qformat->setStoponerror(true);
$qformat->set_display_progress(false);
ob_start();
$ok = $qformat->importpreprocess() && $qformat->importprocess() && $qformat->importpostprocess();
$log = ob_get_clean();
if (!$ok) {
    cli_error("GIFT import failed:\n" . strip_tags($log));
}
$imported = $DB->count_records_sql("SELECT COUNT(1) FROM {question_bank_entries} qbe JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid WHERE qc.contextid = ?", [$qbcontext->id]);
cli_writeln("Imported {$imported} questions from GIFT");

// ---------------------------------------------------------------- 2. final test (Set C + random replacement from Set D)
$pool = $DB->get_record('question_categories', ['contextid' => $qbcontext->id, 'name' => 'Final test pool'], '*', MUST_EXIST);
$evaluate = gdtd_subsection_sectionnum($course->id, 'M3 6. Evaluate');
$everything = 0x11110; // during, immediately after, later while open, after close
$quiz = gdtd_mod('quiz', $evaluate, [
    'name' => 'Final test: Digital Transformation, Frameworks & Indicators',
    'intro' => '<p>6 questions on concepts, frameworks and indicators (Q8–Q13, with random replacement from the spare questions Q14–Q15). '
        . 'Pass mark <strong>70%</strong>. Feedback is shown for every question after you submit. You may retry; your highest grade counts.</p>'
        . '<p class="small text-muted">Question bank status: <strong>DRAFT v0.1</strong> (15.10.2026) &ndash; questions may still be revised by the authors.</p>'
        . gdtd_credit_html(),
    'grade' => 10, 'gradepass' => 7, 'attempts' => 0, 'grademethod' => QUIZ_GRADEHIGHEST,
    'preferredbehaviour' => 'deferredfeedback', 'questionsperpage' => 1, 'shuffleanswers' => 1,
    'reviewattempt' => $everything, 'reviewcorrectness' => $everything, 'reviewmaxmarks' => $everything, 'reviewmarks' => $everything,
    'reviewspecificfeedback' => $everything, 'reviewgeneralfeedback' => $everything,
    'reviewrightanswer' => $everything, 'reviewoverallfeedback' => $everything,
    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionusegrade' => 1, 'completionpassgrade' => 1,
]);
$filter = ['filter' => ['category' => ['jointype' => condition::JOINTYPE_DEFAULT, 'values' => [$pool->id],
    'filteroptions' => ['includesubcategories' => true]]]];
$quizobj = quiz_settings::create($quiz->id);
for ($page = 1; $page <= 6; $page++) {
    $quizobj->get_structure()->add_random_questions($page, 1, $filter);
}
$quizobj->get_grade_calculator()->recompute_quiz_sumgrades();
cli_writeln("   final test: 6 random slots from 'Final test pool' (C-Final + D-Spare, 8 questions)");

// ---------------------------------------------------------------- 3. PTDT rubric
// Scores per level = criterion weight x level (Excellent 100%, Good 80%, Sufficient 60%, Insufficient 0%),
// so the rubric total (max 100) equals the percentage grade.
$criteria = [
    1 => ['Data and comparison table (20%)', 20,
        'All EGDI values and components correct, sourced and dated; clear table.',
        'Values correct with minor omissions in sources.',
        'Some values missing or not sourced.',
        'Data missing, wrong or not sourced.'],
    2 => ['Comparison using concepts (25%)', 25,
        'Three key differences, each explained with a precise Module 3 concept.',
        'Differences explained; concepts used, some loosely.',
        'Mostly descriptive; few concepts.',
        'Description only; no concepts.'],
    3 => ['Risk analysis incl. gender/inclusion (20%)', 20,
        'Risk clearly defined, supported by disaggregated evidence, causes and effects analysed.',
        'Risk defined and supported with some evidence.',
        'Risk named with little evidence.',
        'No clear risk or no evidence.'],
    4 => ['Recommendations (20%)', 20,
        '2–3 specific, feasible measures with actor and measurable indicator.',
        'Feasible measures; indicators partly missing.',
        'General measures without actor or indicator.',
        'No recommendations or not linked to analysis.'],
    5 => ['Global framework (5%)', 5,
        'Framework accurately described and clearly linked to the risk.',
        'Framework correct; link partly explained.',
        'Framework named only.',
        'Missing or wrong.'],
    6 => ['Structure, clarity, sources (10%)', 10,
        'Concise, follows the template, correct APA 7, ≥5 sources.',
        'Clear; minor citation errors.',
        'Hard to follow in places; several citation errors.',
        'Unstructured; sources missing.'],
];
$bands = [['Insufficient (<50%)', 0.0], ['Sufficient (50–69%)', 0.6], ['Good (70–89%)', 0.8], ['Excellent (90–100%)', 1.0]];

function gdtd_rubric(int $cmid, string $name, array $criteria, array $use, array $bands): void {
    $context = context_module::instance($cmid);
    $manager = get_grading_manager($context, 'mod_assign', 'submissions');
    $manager->set_active_method('rubric');
    $controller = $manager->get_controller('rubric');
    $crit = [];
    $sort = 0;
    foreach ($use as $n) {
        [$desc, $weight, $exc, $good, $suff, $insuff] = $criteria[$n];
        $texts = [$insuff, $suff, $good, $exc];
        $levels = [];
        foreach ($bands as $i => [$label, $factor]) {
            $levels['NEWID' . ($i + 1)] = ['definition' => "{$label}: {$texts[$i]}", 'score' => round($weight * $factor, 2)];
        }
        $crit['NEWID' . (++$sort)] = ['sortorder' => $sort, 'description' => $desc, 'levels' => $levels];
    }
    $controller->update_definition((object)[
        'name' => $name,
        'description_editor' => ['text' => '<p>PTDT rubric, Digital Governance Comparison Brief (v1.0, 04.11.2026). '
            . 'Each level scores the criterion weight &times; 100% / 80% / 60% / 0%.</p>', 'format' => FORMAT_HTML, 'itemid' => 0],
        'rubric' => ['criteria' => $crit, 'options' => ['sortlevelsasc' => 1, 'lockzeropoints' => 1, 'alwaysshowdefinition' => 1,
            'showdescriptionteacher' => 1, 'showdescriptionstudent' => 1, 'showscoreteacher' => 1, 'showscorestudent' => 1,
            'enableremarks' => 1, 'showremarksstudent' => 1]],
        'status' => gradingform_controller::DEFINITION_STATUS_READY,
    ]);
    cli_writeln("   rubric '{$name}' on cmid {$cmid}: criteria " . implode(',', $use));
}
gdtd_rubric(gdtd_cmid_by_name('Practical task: Digital Governance Comparison Brief (Blended)'),
    'PTDT rubric - Digital Governance Comparison Brief', $criteria, [1, 2, 3, 4, 5, 6], $bands);
gdtd_rubric(gdtd_cmid_by_name('Practical task: Digital Governance Comparison Brief (MOOC variant)'),
    'PTDT rubric - MOOC variant (criteria 1, 2, 4)', $criteria, [1, 2, 4], $bands);

gdtd_rebuild();
cli_writeln("Assessment done.");
