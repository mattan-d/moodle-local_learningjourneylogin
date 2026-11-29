<?php
// Copyright © CentricApp LTD. dev@centricapp.co.il

/**
 * Login screen for the learning journey portal.
 *
 * Successful sign-in opens the learning journey course list.
 *
 * @package    local_learningjourneylogin
 * @copyright  CentricApp LTD. dev@centricapp.co.il
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/authlib.php');
require_once($CFG->dirroot . '/login/lib.php');
require_once(__DIR__ . '/lib.php');

$PAGE->set_context(context_system::instance());
$PAGE->set_url(local_learningjourneylogin_login_url());
$PAGE->set_pagelayout('embedded');
$PAGE->set_cacheable(false);
$logincopy = local_learningjourneylogin_login_copy();
$PAGE->set_title($logincopy['logintitle']);
$PAGE->set_heading($logincopy['logintitle']);
$PAGE->add_body_class('ljlogin-body lj-dark-mode');
$PAGE->requires->css(new moodle_url('/local/learningjourneylogin/styles.css'));

$coursesurl = local_learningjourneylogin_courses_url();
$afterloginurl = $coursesurl;
$testsession = optional_param('testsession', 0, PARAM_INT);
$errormsg = '';

// Confirm the session cookie works, then open the course list (or the stored return URL).
if ($testsession) {
    if ((int) $testsession === (int) $USER->id) {
        $urltogo = !empty($SESSION->wantsurl) ? (string) $SESSION->wantsurl : $afterloginurl->out(false);
        unset($SESSION->wantsurl);
        redirect(local_learningjourneylogin_course_list_or($urltogo));
    }
    $errormsg = get_string('cookiesnotenabled');
}

if (isloggedin() && !isguestuser() && !$testsession && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    unset($SESSION->lj_saml_auto);
    redirect($coursesurl);
}

// Same entry point as the core login page: auth plugins may redirect (for example SAML2).
if (empty($SESSION->wantsurl) || local_learningjourneylogin_is_site_home_url((string) $SESSION->wantsurl)) {
    $SESSION->wantsurl = $afterloginurl->out(false);
}
foreach (get_enabled_auth_plugins() as $authname) {
    get_auth_plugin($authname)->loginpage_hook();
}

// The app already passed Microsoft 365, so continue that session instead of asking again.
// A recent attempt still shows the form, so a failed return cannot bounce forever.
$samlat = (int) ($SESSION->lj_saml_auto ?? 0);
$samlrecent = $samlat !== 0 && (time() - $samlat) < 60;
if (local_learningjourneylogin_is_app()
    && $_SERVER['REQUEST_METHOD'] !== 'POST'
    && $errormsg === ''
    && empty($SESSION->ljloginerrormsg)
    && !$samlrecent
) {
    $samlurl = local_learningjourneylogin_saml_url();
    if ($samlurl !== null) {
        $SESSION->lj_saml_auto = time();
        redirect($samlurl);
    }
}

$frm = data_submitted();
if ($frm && isset($frm->username) && $errormsg === '') {
    $username = trim(core_text::strtolower((string) $frm->username));
    $password = (string) ($frm->password ?? '');
    $logintoken = isset($frm->logintoken) ? (string) $frm->logintoken : '';
    $errorcode = 0;
    // Login reCAPTCHA exists from Moodle 4.3. Older sites authenticate without it.
    $usecaptcha = function_exists('login_captcha_enabled') && login_captcha_enabled();
    if ($usecaptcha) {
        $loginrecaptcha = $frm->{'g-recaptcha-response'} ?? '';
        $user = authenticate_user_login($username, $password, false, $errorcode, $logintoken, $loginrecaptcha);
    } else {
        $user = authenticate_user_login($username, $password, false, $errorcode, $logintoken);
    }

    if ($user) {
        complete_user_login($user);
        \core\session\manager::apply_concurrent_login_limit($user->id, session_id());

        if (!empty($CFG->nolastloggedin) || empty($CFG->rememberusername)) {
            set_moodle_cookie('');
        } else {
            set_moodle_cookie($USER->username);
        }

        // Profile completion and forced password change still win over the course list.
        $SESSION->wantsurl = $afterloginurl->out(false);
        $urltogo = local_learningjourneylogin_course_list_or(core_login_get_return_url());
        $SESSION->wantsurl = $urltogo;
        unset($SESSION->ljloginerrormsg);
        redirect(new moodle_url('/local/learningjourneylogin/index.php', ['testsession' => $USER->id]));
    }

    if ($errorcode == AUTH_LOGIN_UNAUTHORISED) {
        $errormsg = get_string('unauthorisedlogin', '', $username);
    } else if (defined('AUTH_LOGIN_FAILED_RECAPTCHA') && $errorcode == AUTH_LOGIN_FAILED_RECAPTCHA) {
        $errormsg = get_string('missingrecaptchachallengefield');
    } else {
        $errormsg = get_string('invalidlogin');
    }

    // Never keep the submitted password on the next request.
    $SESSION->ljloginerrormsg = $errormsg;
    $SESSION->ljloginusername = $username;
    redirect(local_learningjourneylogin_login_url());
}

if (!empty($SESSION->ljloginerrormsg)) {
    $errormsg = (string) $SESSION->ljloginerrormsg;
    unset($SESSION->ljloginerrormsg);
}

$usernamevalue = '';
if (!empty($SESSION->ljloginusername)) {
    $usernamevalue = (string) $SESSION->ljloginusername;
    unset($SESSION->ljloginusername);
} else if (!empty($_GET['username'])) {
    $usernamevalue = clean_param($_GET['username'], PARAM_RAW);
} else {
    $usernamevalue = (string) get_moodle_cookie();
}

$recaptchahtml = '';
if (function_exists('login_captcha_enabled') && login_captcha_enabled()) {
    require_once($CFG->libdir . '/recaptchalib_v2.php');
    $recaptchahtml = recaptcha_get_challenge_html(RECAPTCHA_API_URL, $CFG->recaptchapublickey);
}

$showloginform = get_config('core', 'showloginform');
$showloginform = ($showloginform === false || (bool) $showloginform);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_learningjourneylogin/login', [
    ...local_learningjourneylogin_logo(),
    ...$logincopy,
    ...local_learningjourneylogin_identity_providers(),
    'showloginform' => $showloginform,
    'username' => $usernamevalue,
    'error' => $errormsg,
    'haserror' => $errormsg !== '',
    'logintoken' => \core\session\manager::get_login_token(),
    'forgotpasswordurl' => (new moodle_url('/login/forgot_password.php'))->out(false),
    'recaptcha' => $recaptchahtml,
    'hasrecaptcha' => $recaptchahtml !== '',
]);
echo $OUTPUT->footer();
