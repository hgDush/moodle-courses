<?php
// Stage 2 - GDTD-501 course shell + Module 3 structure (5E sub-sections, groups, standard activities).
// Re-runnable: deletes an existing GDTD-501 course first.
//   docker compose cp course php:/opt/course
//   docker compose exec -u www-data php php /opt/course/build-course.php
require(__DIR__ . '/lib/common.php');
global $DB, $CFG, $USER;
require_once($CFG->libdir . '/resourcelib.php');

// ---------------------------------------------------------------- 0. clean start
if ($old = $DB->get_record('course', ['shortname' => GDTD_SHORTNAME])) {
    cli_writeln("Deleting existing course {$old->id} ...");
    delete_course($old, false);
}
$DB->delete_records('scale', ['name' => 'GDTD Pass / Fail']);

// ---------------------------------------------------------------- 1. course
$coursesummary = '<p><strong>Gender and Digital Transformation in Diplomacy (GDTD-501)</strong> &ndash; 5 ECTS, '
    . 'Bachelor (3rd/4th year) / Master (1st year), blended delivery. Public University "Kadri Zeka" (UKZ), '
    . 'AGILE project &ndash; Twin Green &amp; Digital Transition.</p>'
    . '<p>Modules M1&ndash;M5, M9 and M10. Module 3 "Digital Transformation and Global Governance" is also '
    . 'MOOC1-M3 of MOOC-1 "Foundations of Green, Sustainable &amp; Digital Transformation" and part of package C6.</p>'
    . gdtd_credit_html();

$course = gdtd_gen()->create_course([
    'fullname' => 'Gender and Digital Transformation in Diplomacy',
    'shortname' => GDTD_SHORTNAME,
    'idnumber' => GDTD_SHORTNAME,
    'summary' => $coursesummary,
    'summaryformat' => FORMAT_HTML,
    'format' => 'topics',
    'numsections' => 7,
    'lang' => 'en',
    'enablecompletion' => 1,
    'showcompletionconditions' => 1,
    'showgrades' => 1,
    'groupmode' => SEPARATEGROUPS,
    'groupmodeforce' => 0,
    'newsitems' => 5,
], ['createsections' => true]);
cli_writeln("Course created: id {$course->id}");

// ---------------------------------------------------------------- 2. sections M1-M5, M9, M10
$modules = [
    1 => ['M1', 'Introduction to Gender, Technology, and Diplomacy',
        'Introduces the basic concepts of technology in international relations and the gender lens of the course.',
        'Builds on: &ndash; (first module).', 'Prepares for: M2 and M3 &ndash; Module 3 uses the basic concepts of technology in international relations introduced here.'],
    2 => ['M2', 'Gender Perspectives in International Relations',
        'Gender perspectives in international relations and diplomacy.',
        'Builds on: M1.', 'Prepares for: M3 &ndash; Module 3 applies the gender lens from M2 to the digital divide and to digital policy.'],
    4 => ['M4', 'Digital Diplomacy and E-Diplomacy',
        'Concrete digital diplomacy tools: digital ministries, online consular services, virtual and hybrid negotiations, digital public diplomacy.',
        'Builds on: M3 &ndash; the transformation of ministries and international organisations is developed into concrete digital diplomacy tools.', 'Prepares for: M10.'],
    5 => ['M5', 'Gender Equality in Digital Spaces',
        'In-depth analysis of the gender digital divide and gender equality online.',
        'Builds on: M3 &ndash; the gender digital divide introduced in Module 3 is analysed in depth here.', 'Prepares for: M9, M10.'],
    6 => ['M9', 'International Organizations and Gender-Responsive Digital Governance',
        'Gender-responsive digital governance in international organisations.',
        'Builds on: M3 &ndash; global frameworks (UN Global Digital Compact, EU Digital Decade) are revisited from a gender-responsive perspective.', 'Prepares for: M10.'],
    7 => ['M10', 'Policy Design and Future Trends',
        'Final policy design project and future trends.',
        'Builds on: M3 &ndash; the policy brief format of the Module 3 practical task is reused in the final policy design project.', 'Prepares for: &ndash; (final module).'],
];
foreach ($modules as $num => [$code, $title, $desc, $builds, $prepares]) {
    $summary = "<p>{$desc}</p><ul><li>{$builds}</li><li>{$prepares}</li></ul>"
        . '<div class="alert alert-info"><strong>Coming soon.</strong> This module will be filled in when its Module Planner (MPT) is available. '
        . 'Learning objectives, activities and assessment are placeholders.</div>';
    course_update_section($course, $DB->get_record('course_sections', ['course' => $course->id, 'section' => $num]),
        ['name' => "{$code} &ndash; {$title}", 'summary' => $summary, 'summaryformat' => FORMAT_HTML]);
}

$m3summary = <<<HTML
<p>This module moves the course from gender perspectives in international relations (Module 2) to the digital side of the twin transition.
It explains what digital transformation means for states, public administrations, international organisations and diplomatic institutions,
and how the digital domain itself is governed at global level.</p>
<h5>Learning objectives</h5>
<ul>
<li>LO-Obj 1 — Understand the concepts of digitisation, digitalisation and digital transformation and how they reshape public administration, international organisations and diplomatic institutions. (Understand)</li>
<li>LO-Obj 2 - Identify the main actors, forums and frameworks of global digital governance (multistakeholder model, ITU, WSIS/IGF, UN Global Digital Compact, OECD, EU Digital Decade). (Remember/Understand)</li>
<li>LO-Obj 3 - Compare national approaches to digital government using international indicators and policy documents. (Analyse)</li>
<li>LO-Obj 4 - Assess the inclusion, rights and sustainability implications of digital transformation, including the gender digital divide. (Evaluate)</li>
</ul>
<h5>Learning outcomes</h5>
<ul>
<li><strong>LO-1</strong> Explain, with one example each, the difference between digitisation, digitalisation and digital transformation, and describe two ways digital transformation changes the work of a ministry of foreign affairs or an international organisation.</li>
<li><strong>LO-2</strong> Compare the digital government of two countries using the UN E-Government Development Index and its three components (online services, telecommunications infrastructure, human capital), and interpret the main differences.</li>
<li><strong>LO-3</strong> Assess one inclusion or governance risk of digital transformation (e.g. the gender digital divide, data protection, platform dependence) and justify 2–3 policy recommendations in a short policy brief.</li>
</ul>
<p><strong>Workload:</strong> Blended format ~12–13 h (~0.5 ECTS: pre-class, in-class, post-class) &middot; MOOC format (MOOC1-M3) 2–3 h.</p>
<p><strong>Links:</strong> builds on M1 (technology in international relations) and M2 (gender lens); prepares for M4 (digital diplomacy tools), M5 (gender digital divide in depth),
M9 (global frameworks from a gender-responsive perspective) and M10 (policy brief format reused).</p>
<p><strong>How the sections work:</strong> the seven sub-sections follow the 5E model and open one after another when the previous one is complete.
Blended group: sections 2–3 <em>before class</em>, section 4 <em>in class</em>, sections 5–6 <em>after class</em>. MOOC group: work through all sections at your own pace.</p>
HTML;
course_update_section($course, $DB->get_record('course_sections', ['course' => $course->id, 'section' => 3]),
    ['name' => 'M3 &ndash; Digital Transformation and Global Governance', 'summary' => $m3summary . gdtd_credit_html(),
     'summaryformat' => FORMAT_HTML]);

// ---------------------------------------------------------------- 3. users, groups
$students = $DB->get_records_select('user', "username LIKE 'student%'", null, 'username');
foreach (['teacher1', 'teacher2'] as $t) {
    gdtd_gen()->enrol_user($DB->get_field('user', 'id', ['username' => $t]), $course->id, 'editingteacher');
}
gdtd_gen()->enrol_user($DB->get_field('user', 'id', ['username' => 'manager1']), $course->id, 'manager');
$groups = [];
foreach (['Blended', 'MOOC', 'Debate A: states and the UN', 'Debate B: multistakeholder'] as $g) {
    $groups[$g] = gdtd_gen()->create_group(['courseid' => $course->id, 'name' => $g,
        'description' => $g === 'MOOC' ? 'Self-paced MOOC-1 learners' : ($g === 'Blended' ? 'Blended (pre/in/post-class) students' : 'Structured debate (slide 19)')]);
}
$debate = gdtd_gen()->create_grouping(['courseid' => $course->id, 'name' => 'Structured debate']);
gdtd_gen()->create_grouping_group(['groupingid' => $debate->id, 'groupid' => $groups['Debate A: states and the UN']->id]);
gdtd_gen()->create_grouping_group(['groupingid' => $debate->id, 'groupid' => $groups['Debate B: multistakeholder']->id]);
$i = 0;
foreach ($students as $s) {
    gdtd_gen()->enrol_user($s->id, $course->id, 'student');
    $cohort = $DB->get_field_sql("SELECT c.idnumber FROM {cohort} c JOIN {cohort_members} m ON m.cohortid = c.id WHERE m.userid = ?", [$s->id]);
    if ($cohort === 'gdtd501-blended') {
        groups_add_member($groups['Blended']->id, $s->id);
        groups_add_member($groups[$i++ % 2 ? 'Debate B: multistakeholder' : 'Debate A: states and the UN']->id, $s->id);
    } else {
        groups_add_member($groups['MOOC']->id, $s->id);
    }
}
cli_writeln("Enrolled 3 staff + " . count($students) . " students; groups Blended / MOOC / Debate A / Debate B");

// ---------------------------------------------------------------- 4. course header (section 0)
gdtd_mod('forum', 0, ['name' => 'Q&A forum', 'type' => 'qanda',
    'intro' => '<p>Ask questions about the course content, the tasks or the platform. Teachers answer within two working days.</p>']);
gdtd_mod('page', 0, ['name' => 'How this course works', 'intro' => '<p>Navigation, groups, completion and the badge.</p>',
    'content' => <<<HTML
<h4>How this course works</h4>
<ul>
<li><strong>Modules.</strong> The course has seven modules (M1–M5, M9, M10). Module 3 is complete; the other modules are announced as "coming soon".</li>
<li><strong>Two ways to study Module 3.</strong> You are in one of two groups. <em>Blended</em>: you prepare before class (sections 2–3), work in class (section 4) and finish after class (sections 5–6). <em>MOOC</em>: you study on your own following the 5E model (Engage → Explore → Explain → Elaborate → Evaluate) in 2–3 hours. Each group only sees its own version of the practical task.</li>
<li><strong>One step after another.</strong> Each sub-section opens when the activities of the previous one are completed. The completion conditions are shown under every activity.</li>
<li><strong>Interactive elements (H5P).</strong> They work on a computer and in the Moodle mobile app. Feedback appears after every answer; you can retry as often as you like.</li>
<li><strong>Assessment.</strong> Final test (pass mark 70%), reflection (pass/fail) and the practical task "Digital Governance Comparison Brief" graded with a rubric. The practical task is 10% of the course grade.</li>
<li><strong>Micro-credential.</strong> When all conditions are met you automatically receive the badge "Digital Transformation and Global Governance".</li>
<li><strong>Help.</strong> Use the Q&amp;A forum for questions.</li>
</ul>
HTML
    , 'contentformat' => FORMAT_HTML], );

// ---------------------------------------------------------------- 5. Module 3 sub-sections (MPT section 11)
$sub = [
    ['1. Introduction', 'All groups', 'Course introduction: goal, main outcome, completion criteria; expectations survey.'],
    ['2. Engage', 'Blended: pre-class', 'Opening question and mini-diagnosis (3 true/false questions, not graded).'],
    ['3. Explore', 'Blended: pre-class', 'Association cloud, 8 concept–explanation cards, sorting consular services, comparing two e-government portals.'],
    ['4. Explain', 'Blended: in class', 'Interactive lecture (24 slides), eTextbook chapter, milestones, actor map, EGDI, Digital Decade targets, 4-question checkpoint.'],
    ['5. Elaborate', 'Blended: post-class', 'Branching scenario and the practical task "Digital Governance Comparison Brief" (Blended: full brief; MOOC: MOOC variant). Blended in-class: data exercise in pairs and structured debate.'],
    ['6. Evaluate', 'Blended: post-class', 'Final test (6 questions, pass mark 70%) and reflection (pass/fail).'],
    ['7. Closing', 'All groups', 'Results form and the micro-credential badge.'],
];
$subnums = [];
foreach ($sub as [$name, $when, $what]) {
    $inst = gdtd_mod('subsection', 3, ['name' => "M3 {$name}",
        'summary' => "<p><span class=\"badge bg-secondary\">{$when}</span> {$what}</p>"]);
    $subnums[$name] = gdtd_subsection_sectionnum($course->id, "M3 {$name}");
}
$S = fn(string $n) => $subnums[$n];

// ---------------------------------------------------------------- 6. standard (non-H5P) activities
$view = ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => 1];

// 1. Introduction
gdtd_mod('page', $S('1. Introduction'), ['name' => 'Welcome to Module 3: goal, outcome and completion',
    'intro' => '<p>Start here.</p>',
    'content' => '<h4>MOOC1-M3 &ndash; Digital Transformation and Global Governance</h4>'
        . '<p><strong>Main outcome:</strong> The learner compares how two countries organise digital government using the UN EGDI and identifies one inclusion risk of digital transformation.</p>'
        . '<p><strong>Level:</strong> Intermediate (application, case comparison). <strong>Workload:</strong> 2–3 h (MOOC); ~12–13 h in the blended format.</p>'
        . '<h5>Completion conditions</h5><ul>'
        . '<li>All mandatory activities in the five 5E phases completed.</li>'
        . '<li>Final test passed with at least 70%.</li>'
        . '<li>Practical task (MOOC variant) completed according to the rubric (at least 70%).</li>'
        . '<li>Reflection on transfer to own practice submitted (pass/fail).</li></ul>'
        . '<p>Videos: the two module videos ("What is digital governance?" and "Who governs the digital world?") are not part of this build; '
        . 'their questions are delivered as H5P elements instead.</p>' . gdtd_credit_html(),
    'contentformat' => FORMAT_HTML] + $view);
$fb = gdtd_mod('feedback', $S('1. Introduction'), ['name' => 'Expectations survey',
    'intro' => '<p>Three short questions before you start. Answers are anonymous.</p>', 'anonymous' => 1,
    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1]);
$fbgen = gdtd_gen()->get_plugin_generator('mod_feedback');
$fbgen->create_item_multichoice($fb, ['name' => 'How familiar are you with digital government?', 'label' => 'familiar',
    'values' => "Not at all\nA little\nQuite familiar\nVery familiar", 'required' => 1]);
$fbgen->create_item_multichoice($fb, ['name' => 'Which topic interests you most?', 'label' => 'topic',
    'values' => "Digital public services\nGlobal digital governance (UN, IGF)\nThe EU Digital Decade\nThe gender digital divide", 'required' => 1]);
$fbgen->create_item_textarea($fb, ['name' => 'What do you expect to learn in this module?', 'label' => 'expect', 'required' => 0]);

// 2. Engage
gdtd_mod('forum', $S('2. Engage'), ['name' => 'Opening question: which public service did you last use online?',
    'type' => 'single',
    'intro' => '<p><strong>Which public service did you last use online, and who made it possible?</strong></p><p>Reply in 2–3 sentences and read two answers from others.</p>',
    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionposts' => 1]);

// 3. Explore
gdtd_mod('choice', $S('3. Explore'), ['name' => 'Association cloud: digital governance',
    'intro' => '<p>When you hear <em>digital governance</em>, which words come to mind? Choose <strong>3–5 words</strong> from the closed list. After answering, you see the class cloud.</p>',
    'allowmultiple' => 1, 'showresults' => 1 /* after answer */, 'display' => 1, 'publish' => 0,
    'option' => ['Data', 'Platforms', 'Cloud', 'Artificial intelligence', 'Interoperability', 'Once-only', 'Digital identity',
                 'Inclusion', 'Privacy', 'Gender gap', 'Multistakeholder', 'United Nations', 'Sovereignty', 'E-waste'],
    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1]);

// 4. Explain - lecture slides as PDF (accessible / printable alternative to the H5P presentation)
$draftid = file_get_unused_draft_itemid();
get_file_storage()->create_file_from_pathname(['contextid' => context_user::instance($USER->id)->id, 'component' => 'user',
    'filearea' => 'draft', 'itemid' => $draftid, 'filepath' => '/', 'filename' => 'M3_Lecture_Slides.pdf'],
    COURSE_DIR . '/assets/M3_Lecture_Slides.pdf');
gdtd_mod('resource', $S('4. Explain'), ['name' => 'Lecture slides (PDF, 24 slides)',
    'intro' => '<p>Printable version of the Module 3 Lecture Deck (optional - the same slides are in the interactive lecture).</p>',
    'files' => $draftid, 'display' => RESOURCELIB_DISPLAY_OPEN, 'completion' => COMPLETION_TRACKING_MANUAL]);

// 5. Elaborate
$scale = gdtd_gen()->create_scale(['name' => 'GDTD Pass / Fail', 'scale' => 'Fail,Pass', 'courseid' => 0,
    'description' => 'Pass/fail scale for reflections']);
$ptdtsteps = <<<HTML
<p><strong>Context / scenario.</strong> Kosovo's Ministry of Foreign Affairs and Diaspora is preparing its position for a regional meeting on digital cooperation in the Western Balkans, linked to the EU Digital Decade targets and the UN Global Digital Compact. You work as a junior policy analyst. The minister's cabinet asks for a short, evidence-based brief: how does the country's digital government compare with a reference country, what is the most important inclusion or governance risk, and what should the ministry recommend?</p>
<p><strong>What to do (steps):</strong></p>
<ol>
<li>Choose two countries. Country A: Kosovo, Albania or another Western Balkan / partner country. Country B: one EU member state (e.g. Estonia, Denmark or Greece). Justify the choice in 2–3 sentences.</li>
<li>Collect the data. From the UN E-Government Survey 2024 (UN E-Government Knowledgebase), record the EGDI and its three components (Online Services Index, Telecommunications Infrastructure Index, Human Capital Index) for both countries. If a country is not covered by the survey, explain why and use the closest available indicators (e.g. national statistics, EU eGovernment Benchmark).</li>
<li>Read the strategies. Identify the national digital strategy (or digital agenda) of each country and note 2–3 priorities of each.</li>
<li>Compare. Present the indicators in one table and explain the 3 most important differences. Link each difference to a concept from Module 3 (e.g. digital public infrastructure, interoperability, once-only principle, human capital).</li>
<li>Assess one risk. Choose ONE inclusion or governance risk and analyse it for Country A: the gender digital divide (access, skills or participation in digital policymaking), data protection, dependence on foreign platforms, or the environmental footprint of digitalisation. Use at least one gender-disaggregated or inclusion indicator where available (e.g. ITU, OECD, national statistics).</li>
<li>Connect to global governance. Explain how ONE international framework (UN Global Digital Compact, EU Digital Decade / Digital Compass, European Declaration on Digital Rights and Principles, or the IGF process) is relevant to the risk you chose.</li>
<li>Recommend. Write 2–3 concrete, feasible recommendations for the ministry, each with the responsible actor and a measurable indicator of success.</li>
</ol>
<p><strong>Expected output:</strong> A policy brief that a non-specialist decision-maker can read in five minutes: a one-paragraph summary, a comparison table, the risk analysis, and the recommendations. The work must clearly apply Module 3 concepts rather than only describe the two countries.</p>
HTML;
$assigncommon = ['assignsubmission_file_enabled' => 1, 'assignsubmission_file_maxfiles' => 1,
    'assignsubmission_file_filetypes' => '.pdf', 'assignsubmission_onlinetext_enabled' => 0,
    'assignfeedback_comments_enabled' => 1, 'grade' => 100, 'gradepass' => 70, 'submissiondrafts' => 0,
    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1, 'completionusegrade' => 1,
    'completionpassgrade' => 1];
$brief = gdtd_mod('assign', $S('5. Elaborate'), ['name' => 'Practical task: Digital Governance Comparison Brief (Blended)',
    'intro' => $ptdtsteps
        . '<p><strong>Submission:</strong> one PDF, max 1,500 words (excluding table and references), using the Policy Brief Template. '
        . 'File name: <code>M3_&lt;surname&gt;_DigitalGovernanceBrief.pdf</code>. Structure: Summary – Comparison table – Risk analysis – Link to global framework – Recommendations – References (APA 7, at least 5 sources, at least 1 academic). '
        . 'Collect the EGDI data yourself from the UN E-Government Survey 2024.</p><p>Individual task, 3–4 h, weight 10% of the course grade. Graded with the rubric below.</p>',
    'completionpassgrade' => 0] + $assigncommon);
gdtd_set_availability_cm($brief->cmid, gdtd_only_group('Blended'));
$briefmooc = gdtd_mod('assign', $S('5. Elaborate'), ['name' => 'Practical task: Digital Governance Comparison Brief (MOOC variant)',
    'intro' => '<p><strong>MOOC variant (MOOC-1, self-study):</strong> complete steps 1, 2, 4 and 7 only, with <strong>one</strong> recommendation, in <strong>500–700 words</strong>, using the dataset provided in the module. '
        . 'Assessment uses the same rubric, scaled to criteria 1, 2 and 4; pass at 70%.</p>' . $ptdtsteps
        . '<p><strong>Submission:</strong> one PDF named <code>M3_&lt;surname&gt;_DigitalGovernanceBrief.pdf</code>. About 1.5 hours.</p>'] + $assigncommon);
gdtd_set_availability_cm($briefmooc->cmid, gdtd_only_group('MOOC'));
$pairs = gdtd_mod('assign', $S('5. Elaborate'), ['name' => 'In class: guided data exercise (pairs)',
    'intro' => '<p>Work in pairs, 30 minutes, UN E-Government Knowledgebase (slide 18).</p><ol><li>Choose Kosovo or Albania, and one EU member state.</li><li>Collect EGDI, OSI, TII and HCI for both countries.</li><li>Find the biggest gap between the two countries.</li><li>Link it to one concept from this module.</li><li>Submit <strong>three observations</strong> (one partner submits; name both partners).</li></ol><p>Tip: note the survey year and the source of every number. If Kosovo is not covered by the survey, explain why and use national or EU benchmark data instead.</p>',
    'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_file_enabled' => 0, 'grade' => 0,
    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1]);
gdtd_set_availability_cm($pairs->cmid, gdtd_only_group('Blended'));
$deb = gdtd_mod('forum', $S('5. Elaborate'), ['name' => 'In class: structured debate',
    'type' => 'general', 'groupmode' => VISIBLEGROUPS, 'groupingid' => $debate->id,
    'intro' => '<p><strong>"Who should govern the digital domain: states, the UN or multistakeholder forums?"</strong></p>'
        . '<p><em>Group A: states and the UN</em> – legitimacy, sovereignty, equal voice for small states, enforceable commitments. '
        . '<em>Group B: multistakeholder</em> – expertise, speed, inclusion of civil society and the technical community, an open Internet.</p>'
        . '<p>Post your group\'s opening argument, then reply to the other group. Debrief: Whose voices are missing in each model? Where are women and young people in these processes?</p>',
    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionposts' => 1]);
gdtd_set_availability_cm($deb->cmid, gdtd_only_group('Blended'));

// 6. Evaluate
$reflect = gdtd_mod('assign', $S('6. Evaluate'), ['name' => 'Reflection: transfer to your own country',
    'intro' => '<p>In 1-2 sentences: Name one public or diplomatic service in your own country that could be improved through digital transformation, and one group of people who might be left out if it went "digital only". What would you do about it?</p>'
        . '<p><em>Pass criterion: the answer names a concrete service AND a concrete group at risk AND one measure.</em></p>',
    'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_onlinetext_wordlimit' => 120,
    'assignsubmission_onlinetext_wordlimitenabled' => 1, 'assignsubmission_file_enabled' => 0,
    'grade' => -$scale->id, 'gradepass' => 2, 'submissiondrafts' => 0,
    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1, 'completionusegrade' => 1,
    'completionpassgrade' => 1]);

// 7. Closing
$res = gdtd_mod('feedback', $S('7. Closing'), ['name' => 'Results form',
    'intro' => '<p>Tell us how the module worked for you. It takes 2 minutes and helps us improve MOOC-1.</p>', 'anonymous' => 1,
    'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1]);
$fbgen->create_item_multichoicerated($res, ['name' => 'I can now compare the digital government of two countries using the EGDI.', 'label' => 'lo2',
    'values' => "1####Strongly disagree\n2####Disagree\n3####Agree\n4####Strongly agree", 'required' => 1]);
$fbgen->create_item_multichoicerated($res, ['name' => 'I can name one inclusion risk of digital transformation, including the gender digital divide.', 'label' => 'lo3',
    'values' => "1####Strongly disagree\n2####Disagree\n3####Agree\n4####Strongly agree", 'required' => 1]);
$fbgen->create_item_multichoice($res, ['name' => 'How long did the module take you?', 'label' => 'time',
    'values' => "Less than 2 hours\n2–3 hours\n3–5 hours\nMore than 5 hours", 'required' => 1]);
$fbgen->create_item_textarea($res, ['name' => 'Which interactive element helped you most, and what should we improve?', 'label' => 'improve', 'required' => 0]);
gdtd_mod('page', $S('7. Closing'), ['name' => 'Micro-credential: Digital Transformation and Global Governance',
    'intro' => '<p>What the badge confirms and how to earn it.</p>',
    'content' => '<p>Micro-credential: Digital Transformation and Global Governance confirms the achievement of competence in digital governance analysis. '
        . 'The participant is able to compare how two countries organise digital government using the UN E-Government Development Index and to identify '
        . 'an inclusion risk of digital transformation. Award conditions: passing the final activity, completing the reflection and meeting the '
        . 'rubric/quiz criteria at a minimum of 70%. Level: Intermediate. Workload: 2–3 hours.</p>' . gdtd_credit_html(),
    'contentformat' => FORMAT_HTML] + $view);

gdtd_rebuild();
cli_writeln("Structure done. Sub-section numbers: " . json_encode($subnums));
