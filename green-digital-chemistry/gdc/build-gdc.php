<?php
// Green and Digital Chemistry (GDC) - adds the course to the existing Moodle site. Re-runnable.
//   php /opt/gdc/build-gdc.php
require(__DIR__ . '/lib/common.php');
require_once($CFG->dirroot . '/question/format.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->libdir . '/filterlib.php');
require_once($CFG->libdir . '/badgeslib.php');
require_once($CFG->dirroot . '/badges/criteria/award_criteria.php');
require_once($CFG->libdir . '/resourcelib.php');
global $DB, $USER, $CFG;

use core_question\local\bank\question_bank_helper;
use core_question\local\bank\condition;
use mod_quiz\quiz_settings;
use core_h5p\factory;
use core_h5p\helper;

// ---------------------------------------------------------------- 0. site settings + clean start
filter_set_global_state('mathjaxloader', TEXTFILTER_ON);           // formulas such as atom economy
if ($old = $DB->get_record('course', ['shortname' => GDTD_SHORTNAME])) {
    cli_writeln("Deleting old GDC course {$old->id}");
    delete_course($old, false);
}
$auto = ['completion' => COMPLETION_TRACKING_AUTOMATIC];
$view = $auto + ['completionview' => 1];

// ---------------------------------------------------------------- 1. course and sections
$course = gdtd_gen()->create_course([
    'fullname' => 'Green and Digital Chemistry', 'shortname' => GDTD_SHORTNAME, 'idnumber' => GDTD_SHORTNAME,
    'summary' => '<p>Six modules on green and digital chemistry: from Bhopal to prevention, the twelve principles and green metrics, '
        . 'to life-cycle assessment, green analytical chemistry, sensors and automation, AI and machine learning, and environmental '
        . 'surveillance. Every module follows <strong>Learn → Explore → Apply → Check → Reflect</strong>.</p>' . gdtd_credit_html(),
    'summaryformat' => FORMAT_HTML, 'format' => 'topics', 'numsections' => 9, 'lang' => 'en',
    'enablecompletion' => 1, 'showcompletionconditions' => 1, 'groupmode' => SEPARATEGROUPS,
], ['createsections' => true]);
cli_writeln("Course id {$course->id}");

$names = [1 => 'Welcome and course map', 2 => 'M1 Introduction to Green Chemistry',
    3 => 'M2 LCA, Green Solvents and Digital Process Design', 4 => 'M3 Green Analytical Chemistry',
    5 => 'M4 Sensors, Monitoring and Automation', 6 => 'M5 AI and Machine Learning in Chemistry',
    7 => 'M6 Environmental Surveillance and Digital Monitoring', 8 => 'Resources: glossary, formulas, references',
    9 => 'Instructor only (hidden from students)'];
$m1summary = '<p><strong>Time budget:</strong> about 28–35 h of practical work (9 tasks) plus reading of the e-textbook.</p>'
    . '<p><strong>Expected learning outcomes (e-textbook):</strong></p><ol>'
    . '<li>Argue, using a worked example, why designing a hazard out is preferable to containing it.</li>'
    . '<li>Classify a given safety measure as addressing hazard or exposure.</li>'
    . '<li>Position a described intervention on the waste-management hierarchy and justify the placement.</li>'
    . '<li>Summarise the significance of the 1990 Pollution Prevention Act and the 1998 twelve principles for the development of the field.</li></ol>'
    . '<p><strong>Lab outcomes LO1–LO8</strong> (wording to be confirmed with the Module 1 lab manual): LO1 preventive case, LO2 hazard vs exposure, '
    . 'LO3 waste hierarchy, LO4 history and principles, LO5 green metrics, LO6 solvents and claims, LO7 industrial cases, LO8 real-time analysis.</p>';
$other = [
    3 => '<p>Learners should be able to: explain the principles, methodology and applications of Life Cycle Assessment (LCA) in chemical manufacturing; '
        . 'develop basic Life Cycle Inventory (LCI) models and interpret Life Cycle Impact Assessment (LCIA) results; use Hansen Solubility Parameters '
        . 'to assess solvent-solute compatibility; evaluate solvents using environmental, health, safety, technical and economic criteria; integrate '
        . 'process simulation with LCA; apply Multi-Criteria Decision Analysis (MCDA) to solvent and process selection.</p>'
        . '<p>Practical work in the source: quantitative LCA and solvent screening; solvent selection; integrated solvent-recovery assessment.</p>',
    4 => '<p>Students learn to evaluate and improve analytical procedures with green metrics: the Analytical Eco-Scale, GAPI and AGREE, '
        . 'plus E-factor, PMI and life-cycle assessment of analytical workflows.</p><p>Practical work in the source: 10 tasks including Eco-Scale, '
        . 'AGREE, GAPI, LCA of workflows and a capstone (Module 3 lab manual 2026).</p>',
    5 => '<p>Expected outcomes: explain how a physical quantity is transformed into a digital measurement and identify likely error sources; develop a '
        . 'basic sensor-monitoring architecture for a laboratory or environmental application; interpret a calibration relationship and justify a '
        . 'sampling strategy; propose an automation loop and explain how it could reduce energy or material waste.</p>'
        . '<p><em>Framing for chemists:</em> the source is written for physics; here it extends Module 1 sections 1.2.4 (sensors) and principle 11 '
        . '(real-time analysis) to the chemistry laboratory. Practical work: "Build a Green Monitoring Loop".</p>',
    6 => '<p>Intended outcomes: distinguish AI, ML and deep learning; select a molecular representation for a prediction task; curate a dataset to '
        . 'FAIR standards; train, validate and critically evaluate a model, avoiding optimistic validation; explain neural and graph-based architectures.</p>'
        . '<p>Builds on Module 1 section 1.2.5.</p>',
    7 => '<p>Expected outcomes: design a conceptual low-power IoT monitoring network; interpret environmental datasets with data cleaning, visualisation '
        . 'and introductory machine learning; apply remote sensing and GIS; translate environmental data into sustainability indicators.</p>'
        . '<p><em>Framing for chemists:</em> the source is written for biosciences; here it extends Module 1 section 1.2.6 (environmental surveillance) '
        . 'to monitoring the emissions and environmental fate of chemicals.</p>',
];
foreach ($names as $n => $name) {
    $summary = $n == 2 ? $m1summary : ($other[$n] ?? '');
    course_update_section($course, $DB->get_record('course_sections', ['course' => $course->id, 'section' => $n]),
        ['name' => $name, 'summary' => $summary . ($n >= 2 && $n <= 7 ? gdtd_credit_html() : ''), 'summaryformat' => FORMAT_HTML,
         'visible' => $n == 9 ? 0 : 1]);
}

// ---------------------------------------------------------------- 2. people and groups
foreach (['teacher1', 'teacher2'] as $u) {
    gdtd_gen()->enrol_user($DB->get_field('user', 'id', ['username' => $u]), $course->id, 'editingteacher');
}
$grouping = gdtd_gen()->create_grouping(['courseid' => $course->id, 'name' => 'Lab groups']);
$gids = [];
foreach (['Lab group A', 'Lab group B', 'Lab group C'] as $g) {
    $gids[] = $gr = gdtd_gen()->create_group(['courseid' => $course->id, 'name' => $g]);
    gdtd_gen()->create_grouping_group(['groupingid' => $grouping->id, 'groupid' => $gr->id]);
}
$i = 0;
foreach ($DB->get_records_select('user', "username LIKE 'student%'", null, 'username') as $s) {
    gdtd_gen()->enrol_user($s->id, $course->id, 'student');
    groups_add_member($gids[$i++ % 3]->id, $s->id);
}

// ---------------------------------------------------------------- 3. Module 1 subsections
$sub = [];
foreach (['Learn', 'Explore', 'Apply', 'Check', 'Reflect'] as $k => $p) {
    $desc = ['Read the e-textbook and the lecture.', 'Interactive elements: try, get feedback, try again.',
        'The nine practical tasks (28–35 h).', 'Knowledge check (22 questions) and discussion.', 'Reflection journal and the badge.'][$k];
    gdtd_mod('subsection', 2, ['name' => "M1 " . ($k + 1) . ". $p", 'summary' => "<p>$desc</p>"]);
    $sub[$p] = gdtd_subsection_sectionnum($course->id, "M1 " . ($k + 1) . ". $p");
}

// ---------------------------------------------------------------- 4. H5P elements
$factory = new factory();
$fs = get_file_storage();
$cb = new \core_contentbank\contentbank();
$cctx = context_course::instance($course->id);
$display = helper::get_display_options($factory->get_core(), (object)['export' => 1, 'embed' => 0, 'copyright' => 1]);
function gdc_h5p(string $file, int $section, array $el, bool $graded): int {
    global $fs, $cb, $cctx, $USER, $display, $factory;
    $path = COURSE_DIR . '/h5p/' . $file;
    $uctx = context_user::instance($USER->id);
    $d = file_get_unused_draft_itemid();
    $f = $fs->create_file_from_pathname(['contextid' => $uctx->id, 'component' => 'user', 'filearea' => 'draft', 'itemid' => $d,
        'filepath' => '/', 'filename' => $file], $path);
    $cb->create_content_from_file($cctx, $USER->id, $f)->set_name($el['title']);
    $d2 = file_get_unused_draft_itemid();
    $fs->create_file_from_pathname(['contextid' => $uctx->id, 'component' => 'user', 'filearea' => 'draft', 'itemid' => $d2,
        'filepath' => '/', 'filename' => $file], $path);
    $intro = '<p><strong>About ' . (int)$el['minutes'] . ' minutes.</strong> Outcomes: ' . s($el['lo']) . '</p><p><strong>Source:</strong> '
        . s($el['source']) . '</p>' . gdtd_credit_html();
    $fields = ['name' => $el['title'], 'intro' => $intro, 'packagefile' => $d2, 'displayoptions' => $display,
        'completion' => COMPLETION_TRACKING_AUTOMATIC, 'enabletracking' => 1];
    $fields += $graded ? ['grade' => 100, 'grademethod' => 1, 'completionusegrade' => 1] : ['grade' => 0, 'completionview' => 1];
    $inst = gdtd_mod('h5pactivity', $section, $fields);
    $pkg = current($fs->get_area_files(context_module::instance($inst->cmid)->id, 'mod_h5pactivity', 'package', 0, 'id', false));
    $ok = helper::save_h5p($factory, $pkg, (object)['frame' => 1, 'export' => 1, 'embed' => 0, 'copyright' => 1]);
    cli_writeln($ok ? "     valid" : "     !! INVALID " . json_encode($factory->get_framework()->getMessages('error')));
    return $inst->cmid;
}
$els = json_decode(file_get_contents(COURSE_DIR . '/h5p/elements.json'), true);
$cm = [];
// Welcome: intro video
$cm['video'] = gdc_h5p('GDC_00_course_introduction.h5p', 1, ['title' => 'Course introduction (interactive video, 2.5 min)',
    'minutes' => 3, 'lo' => 'orientation', 'source' => 'Module 1 e-textbook; course assignment. Own animation, English subtitles.'], false);
$secfor = ['Learn' => $sub['Learn'], 'Explore' => $sub['Explore'], 'Check' => $sub['Check'], 'Reflect' => $sub['Reflect']];
foreach ($els as $el) {
    if (str_starts_with($el['file'], 'M1')) {
        $cm[$el['file']] = gdc_h5p($el['file'], $secfor[$el['section']], $el, $el['graded']);
    } else {
        $n = (int)substr($el['file'], 1, 1) + 1;                 // M2 -> section 3
        $cm[$el['file']] = gdc_h5p($el['file'], $n, $el, false);
    }
}

// ---------------------------------------------------------------- 5. pages in Welcome, Resources, Instructor
$page = fn($sec, $name, $html, $c = true) => gdtd_mod('page', $sec, ['name' => $name, 'intro' => '', 'content' => $html . gdtd_credit_html(),
    'contentformat' => FORMAT_HTML] + ($c ? $view : []));
$page(1, 'Course map', '<h4>Six modules</h4><ol><li>Introduction to Green Chemistry (complete)</li><li>LCA, Green Solvents and Digital Process Design</li>'
    . '<li>Green Analytical Chemistry</li><li>Sensors, Monitoring and Automation</li><li>AI and Machine Learning in Chemistry</li>'
    . '<li>Environmental Surveillance and Digital Monitoring</li></ol><p>Modules 4–6 deepen Module 1 sections 1.2.4–1.2.6 (sensors, AI, monitoring).</p>');
$page(1, 'How to study', '<p>Each module: <strong>Learn</strong> (e-textbook, slides) → <strong>Explore</strong> (H5P) → <strong>Apply</strong> '
    . '(practical tasks) → <strong>Check</strong> (quiz, discussion) → <strong>Reflect</strong> (journal, badge). Each step opens when the previous one '
    . 'is complete; the course index shows your progress.</p>');
$page(1, 'Assessment overview', '<ul><li>9 practical tasks in Module 1 (assignments, group work, a workshop with peer review), each graded with a rubric from the lab manual.</li>'
    . '<li>Module 1 knowledge check: 22 questions across LO1–LO8 with worked solutions; pass mark 70 %.</li>'
    . '<li>Badge <strong>Green Chemistry Foundations</strong> after Module 1.</li></ul>');
$page(1, 'Safety and ethics note', '<p>This course is educational. It contains no laboratory procedures beyond the supplied materials. '
    . 'Follow your institution\'s safety rules and the safety data sheets of every substance. Do not upload personal data of others to AI tools.</p>');
$page(8, 'Formula sheet', '<p>Atom economy: \\( AE = \\dfrac{M_{\\text{desired product}}}{\\sum M_{\\text{reactants}}} \\times 100\\,\\% \\)</p>'
    . '<p>E-factor: \\( E = \\dfrac{m_{\\text{waste}}}{m_{\\text{product}}} \\)</p><p>Process mass intensity: \\( \\text{PMI} = \\dfrac{\\sum m_{\\text{inputs}}}{m_{\\text{product}}} = E + 1 \\)</p>'
    . '<p>Percentage yield: \\( \\%\\,\\text{yield} = \\dfrac{m_{\\text{actual}}}{m_{\\text{theoretical}}} \\times 100\\,\\% \\)</p>', false);
$page(8, 'References and credits', '<p>Main sources: the six Egerton University e-textbooks (Kibet, Oeba, Wamalwa and co-authors). Key references cited there include '
    . 'Anastas & Warner (1998), Sheldon (2007), Constable et al. (2002), Prat et al. (2015), Bodner (2017).</p>'
    . '<p>Diagrams, video and badge image: own work, drawn with code (no AI-generated images).</p>', false);
$page(9, 'Instructor answer keys (lab manual)', '<p>To be added from the Module 1 lab manual (answer keys for the 9 tasks). Not visible to students.</p>', false);
$page(9, 'Accuracy notes for the authors', '<p>Module 1, section 1.2.2.2: the maleic anhydride example gives 96/240 = 40 % and then 43 %. '
    . 'With C6H6 + 4.5 O2 → C4H2O3 + 2 CO2 + 2 H2O: 98.1 ÷ 222.1 × 100 % = 44 %. Module 1 section 1.2.3 is titled "Green Analytical Chemistry" '
    . 'but covers catalysis. Module 4 and 6 headers say "Physics" and "Biosciences".</p>', false);
$gl = gdtd_mod('glossary', 8, ['name' => 'Glossary of green and digital chemistry', 'intro' => '<p>Key terms from the e-textbooks.</p>']);
$glgen = gdtd_gen()->get_plugin_generator('mod_glossary');
foreach ([['Hazard', 'The intrinsic capacity of a substance or process to cause harm.'], ['Exposure', 'Contact of people or the environment with a hazard.'],
          ['Atom economy', 'Percentage of reactant atoms that end up in the desired product; fixed by stoichiometry.'],
          ['E-factor', 'Mass of waste per unit mass of product (Sheldon).'], ['PMI', 'Total mass of inputs per unit mass of product; PMI = E-factor + 1.'],
          ['Life-cycle assessment', 'Accounting of impacts from raw-material extraction to end of life.'],
          ['Burden-shifting', 'Reducing one impact while creating or moving another.'], ['GAPI', 'Green Analytical Procedure Index, a colour-coded pictogram.'],
          ['FAIR data', 'Findable, Accessible, Interoperable, Reusable.'], ['Environmental surveillance', 'Systematic collection, analysis, interpretation and communication of information about environmental conditions over time.']] as [$c, $d]) {
    $glgen->create_content($gl, ['concept' => $c, 'definition' => "<p>$d</p>"]);
}

// ---------------------------------------------------------------- 6. question bank (Moodle XML) and quizzes
$qbank = question_bank_helper::create_default_open_instance($course, 'GDC question bank');
$qctx = context_module::instance($qbank->id);
$f = new qformat_xml();
$f->setCategory(question_get_default_category($qctx->id, true)); $f->setContexts([$qctx]); $f->setCourse($course);
$f->setFilename(COURSE_DIR . '/GDC_question_bank.xml'); $f->setRealfilename('GDC_question_bank.xml'); $f->setMatchgrades('error');
$f->setCatfromfile(true); $f->setContextfromfile(false); $f->setStoponerror(true); $f->set_display_progress(false);
ob_start(); $ok = $f->importpreprocess() && $f->importprocess() && $f->importpostprocess(); $log = ob_get_clean();
if (!$ok) { cli_error(strip_tags($log)); }
$every = 0x11110;
function gdc_quiz(int $section, string $name, string $catname, int $n, float $pass, array $extra = []): int {
    global $DB, $qctx, $every;
    $cat = $DB->get_record('question_categories', ['contextid' => $qctx->id, 'name' => $catname], '*', MUST_EXIST);
    $q = gdtd_mod('quiz', $section, array_merge(['name' => $name, 'intro' => "<p>$n questions. Feedback and worked solutions after each attempt.</p>",
        'grade' => 10, 'gradepass' => $pass, 'attempts' => 0, 'grademethod' => QUIZ_GRADEHIGHEST, 'preferredbehaviour' => 'deferredfeedback',
        'questionsperpage' => 1, 'reviewattempt' => $every, 'reviewcorrectness' => $every, 'reviewmarks' => $every, 'reviewmaxmarks' => $every,
        'reviewspecificfeedback' => $every, 'reviewgeneralfeedback' => $every, 'reviewrightanswer' => $every, 'reviewoverallfeedback' => $every,
        'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionusegrade' => 1], $extra));
    $qs = quiz_settings::create($q->id);
    $qs->get_structure()->add_random_questions(1, $n, ['filter' => ['category' => ['jointype' => condition::JOINTYPE_DEFAULT,
        'values' => [$cat->id], 'filteroptions' => ['includesubcategories' => false]]]]);
    $qs->get_grade_calculator()->recompute_quiz_sumgrades();
    return $q->cmid;
}
$cm['kc'] = gdc_quiz($sub['Check'], 'Module 1 knowledge check', 'GDC Module 1 knowledge check', 22, 7, ['completionpassgrade' => 1]);
foreach ([2 => 3, 3 => 4, 4 => 5, 5 => 6, 6 => 7] as $m => $sec) {
    gdc_quiz($sec, "M$m short quiz", "GDC Module $m quiz", 4, 5);
}

// ---------------------------------------------------------------- 7. Module 1 practical tasks (Apply)
$tasks = [
    [1, 'Hazard or Exposure? Re-examining the Bhopal Design Failure', 'Case study · individual · 2–3 h', 'LO1, LO2', 'assign', false, 'M1-04-explore-dnd-hazard-exposure.h5p'],
    [2, 'Climbing the Hierarchy: Positioning Interventions and Reading the Pollution Prevention Act', 'Simulation · group 2–3 · 2–3 h', 'LO3, LO4', 'assign', true, 'M1-05-explore-dnd-waste-hierarchy.h5p'],
    [3, 'Mapping the Twelve Principles: Synergies and Tensions', 'Strategic design · group 2–3 · 3 h', 'LO4, LO1, LO7', 'workshop', true, 'M1-06-explore-hotspots-principles.h5p'],
    [4, 'Measuring Greenness: Atom Economy, E-factor and PMI Workbook', 'Calculation · individual · 3–4 h', 'LO5, LO4', 'assign', false, 'M1-07-explore-blanks-metrics.h5p'],
    [5, 'The Solvent Selection Challenge', 'Decision exercise · group 2–3 · 3 h', 'LO6, LO5', 'assign', true, 'M1-08-explore-branching-solvents.h5p'],
    [6, 'Greener Means Cheaper? Dissecting the Ibuprofen and Sitagliptin Redesigns', 'Case study · group 2–3 · 3–4 h', 'LO7, LO1, LO4', 'assign', true, 'M1-09-explore-accordion-redesigns.h5p'],
    [7, 'Is It Really Green? Auditing a Bio-Based Claim', 'Role-play · group 4–6 · 3 h', 'LO6, LO7, LO1', 'assign', true, 'M1-10-explore-mark-the-words.h5p'],
    [8, 'Real-Time Analysis in Practice: Using In-Situ Data to Prevent By-Products', 'Data analysis · individual · 3–4 h', 'LO8, LO5', 'assign', false, null],
    [9, 'Capstone: Green Audit and Redesign of a Reaction from Your Own Practice', 'Reflective practice · individual · 6–8 h', 'LO1–LO3, LO5–LO8', 'assign', false, 'M1-12-reflect-summary.h5p'],
];
foreach ($tasks as [$n, $title, $meta, $lo, $type, $group, $h5p]) {
    $intro = "<p><strong>$meta</strong> · Outcomes: $lo</p><p>Prepare with the H5P element"
        . ($h5p ? ' in <em>Explore</em>' : ' (not applicable)') . ".</p><div class=\"alert alert-warning\">Full task instructions, worksheet, data set and rubric "
        . "come from the Module 1 lab manual (PTDT) and will be added when the file is available.</div>";
    $common = ['name' => "Task $n: $title", 'intro' => $intro] + $auto;
    if ($type === 'workshop') {
        gdtd_mod('workshop', $sub['Apply'], $common + ['groupmode' => SEPARATEGROUPS, 'groupingid' => $grouping->id,
            'instructauthors' => '<p>Submit your group\'s principles map; then assess two other submissions.</p>', 'completionview' => 1]);
        continue;
    }
    $fields = $common + ['assignsubmission_file_enabled' => 1, 'assignsubmission_file_maxfiles' => 3, 'assignsubmission_onlinetext_enabled' => 1,
        'grade' => 100, 'submissiondrafts' => 0, 'completionsubmit' => 1];
    if ($group) {
        $fields += ['teamsubmission' => 1, 'teamsubmissiongroupingid' => $grouping->id, 'preventsubmissionnotingroup' => 1,
            'groupmode' => SEPARATEGROUPS, 'groupingid' => $grouping->id];
    }
    gdtd_mod('assign', $sub['Apply'], $fields);
    if (in_array($n, [6, 7])) {
        gdtd_mod('forum', $sub['Apply'], ['name' => "Task $n discussion" . ($n == 7 ? ' (role-play)' : ''), 'type' => 'general',
            'intro' => '<p>Discuss the case in your group before you submit.</p>', 'groupmode' => SEPARATEGROUPS, 'groupingid' => $grouping->id]);
    }
}
gdtd_mod('quiz', $sub['Apply'], ['name' => 'Task 4: metrics practice quiz (randomised values)', 'intro' => '<p>Practice calculations, new numbers on every attempt.</p>',
    'grade' => 10, 'attempts' => 0, 'preferredbehaviour' => 'immediatefeedback']);
$t4 = $DB->get_record('quiz', ['course' => $course->id, 'name' => 'Task 4: metrics practice quiz (randomised values)']);
$qs = quiz_settings::create($t4->id);
foreach ($DB->get_records_sql("SELECT q.id FROM {question} q JOIN {question_versions} v ON v.questionid=q.id JOIN {question_bank_entries} e ON e.id=v.questionbankentryid
        JOIN {question_categories} c ON c.id=e.questioncategoryid WHERE c.contextid=? AND q.qtype IN ('calculatedsimple','numerical') AND q.parent=0", [$qctx->id]) as $q) {
    quiz_add_quiz_question($q->id, $t4);
}
$qs->get_grade_calculator()->recompute_quiz_sumgrades();

// ---------------------------------------------------------------- 8. Check + Reflect
$cm['forum'] = gdtd_mod('forum', $sub['Check'], ['name' => 'Discussion questions (e-textbook 1.4)', 'type' => 'general',
    'intro' => '<p>Choose one of the nine discussion questions of section 1.4, post your answer and reply to one classmate.</p>',
    'completionposts' => 1] + $auto)->cmid;
$cm['journal'] = gdtd_mod('assign', $sub['Reflect'], ['name' => 'Reflection journal', 'intro' => '<p>Consider a chemical system, experiment, '
    . 'analytical method or synthesis you know. Reflect on the feedstock, solvents, energy and waste, and name one practical change that would '
    . 'improve its environmental performance (e-textbook, Reflection on Green Chemistry).</p>',
    'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_file_enabled' => 0, 'grade' => 0, 'completionsubmit' => 1] + $auto)->cmid;

// ---------------------------------------------------------------- 9. Learn -> Explore -> Apply -> Check -> Reflect
gdtd_rebuild();
$mi = get_fast_modinfo($course);
$order = ['Learn', 'Explore', 'Apply', 'Check', 'Reflect'];
for ($k = 1; $k < 5; $k++) {
    $conds = [];
    foreach ($mi->get_sections()[$sub[$order[$k - 1]]] ?? [] as $id) {
        $c = $mi->get_cm($id);
        if ($c->completion == COMPLETION_TRACKING_AUTOMATIC && $c->modname !== 'assign' && $c->modname !== 'workshop') {
            $conds[] = ['type' => 'completion', 'cm' => (int)$id, 'e' => COMPLETION_COMPLETE];
        }
    }
    if ($order[$k - 1] === 'Apply') {          // tasks are marked by teachers: Check opens after Explore is done
        $conds = [];
    }
    gdtd_set_availability_section($course->id, $sub[$order[$k]],
        $conds ? json_encode(['op' => '&', 'c' => $conds, 'showc' => array_fill(0, count($conds), true)]) : null);
}
gdtd_rebuild();

// ---------------------------------------------------------------- 10. badge + course completion
$bid = $DB->insert_record('badge', (object)['name' => 'Green Chemistry Foundations',
    'description' => 'Awarded after Module 1: e-textbook studied, knowledge check passed (70 %), discussion and reflection journal completed.',
    'timecreated' => time(), 'timemodified' => time(), 'usercreated' => $USER->id, 'usermodified' => $USER->id,
    'issuername' => 'Green and Digital Chemistry course team', 'issuerurl' => $CFG->wwwroot, 'issuercontact' => $CFG->noreplyaddress,
    'type' => BADGE_TYPE_COURSE, 'courseid' => $course->id, 'messagesubject' => 'Badge: Green Chemistry Foundations',
    'message' => '<p>Congratulations, you earned %badgename%.</p>', 'attachment' => 1, 'notification' => 0,
    'status' => BADGE_STATUS_INACTIVE, 'version' => '1.0', 'language' => 'en', 'imagecaption' => 'Badge image drawn with code']);
$badge = new badge($bid);
$tmp = make_request_directory() . '/b.png';
copy(COURSE_DIR . '/badge.png', $tmp);
badges_process_badge_image($badge, $tmp);
$crit = [$cm['M1-01-learn-interactive-book.h5p'], $cm['kc'], $cm['forum'], $cm['journal']];
award_criteria::build(['criteriatype' => BADGE_CRITERIA_TYPE_OVERALL, 'badgeid' => $bid])->save(['agg' => BADGE_CRITERIA_AGGREGATION_ALL]);
award_criteria::build(['criteriatype' => BADGE_CRITERIA_TYPE_ACTIVITY, 'badgeid' => $bid])->save(
    ['agg' => BADGE_CRITERIA_AGGREGATION_ALL] + array_combine(array_map(fn($c) => "module_$c", $crit), $crit));
(new badge($bid))->set_status(BADGE_STATUS_ACTIVE);
require_once($CFG->dirroot . '/completion/criteria/completion_criteria_activity.php');
$cc = new completion_criteria_activity();
$ccdata = (object)['id' => $course->id, 'criteria_activity' => array_fill_keys($crit, 1)];
$cc->update_config($ccdata);
$agg = new completion_aggregation(['course' => $course->id, 'criteriatype' => COMPLETION_CRITERIA_TYPE_ACTIVITY]);
$agg->setMethod(COMPLETION_AGGREGATION_ALL); $agg->save();

gdtd_rebuild();
cli_writeln("GDC course built: " . count($els) . " H5P + intro video, 27 questions in quizzes, 9 tasks, badge, completion rule.");
