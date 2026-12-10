<?php
// Copyright © CentricApp LTD. dev@centricapp.co.il

/**
 * List every course that uses the learningjourneyapp course format.
 *
 * @package    local_learningjourneylogin
 * @copyright  CentricApp LTD. dev@centricapp.co.il
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$PAGE->set_context(context_system::instance());
$PAGE->set_url(local_learningjourneylogin_courses_url());
$PAGE->set_pagelayout('embedded');
$PAGE->set_title(get_string('coursesheading', 'local_learningjourneylogin'));
$PAGE->set_heading(get_string('coursesheading', 'local_learningjourneylogin'));
// Same chrome as the learning journey (app) course pages.
$PAGE->add_body_class('ljlogin-body ljlogin-courses-body lj-content-only lj-dark-mode');
$PAGE->requires->css(new moodle_url('/course/format/learningjourneyapp/styles.css'));
$PAGE->requires->css(new moodle_url('/local/learningjourneylogin/styles.css', ['v' => 2026121000]));

if (!isloggedin() || isguestuser()) {
    redirect(local_learningjourneylogin_login_url());
}
require_login();

require_once($CFG->dirroot . '/course/format/learningjourneyapp/lib.php');

$courses = local_learningjourneylogin_get_courses();
$count = count($courses);
$single = $count === 1;
if ($single) {
    $PAGE->add_body_class('lj-one-journey');
}

$PAGE->requires->js_call_amd('format_learningjourneyapp/contentonly', 'init');

$welcome = local_learningjourneylogin_welcome_greeting();

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_learningjourneylogin/courses', [
    'heading' => get_string('coursesheading', 'local_learningjourneylogin'),
    'welcome' => $welcome,
    'haswelcome' => $welcome !== '',
    'intro' => get_string('coursesintro', 'local_learningjourneylogin'),
    'countlabel' => get_string('coursescount', 'local_learningjourneylogin', $count),
    'hascourses' => $count > 0,
    'single' => $single,
    'course' => $single ? $courses[0] : null,
    'startlabel' => get_string('startjourney', 'local_learningjourneylogin'),
    'nocourses' => get_string('nocourses', 'local_learningjourneylogin'),
    'courses' => $courses,
    'enterlabel' => get_string('entercourse', 'local_learningjourneylogin'),
    'enrolledlabel' => get_string('enrolled', 'local_learningjourneylogin'),
    'hiddenlabel' => get_string('hiddencourse', 'local_learningjourneylogin'),
]);
echo $OUTPUT->footer();
