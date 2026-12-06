<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__ . '/../../config.php');

$context = context::instance_by_id(required_param('contextid', PARAM_INT));
$kind = required_param('kind', PARAM_ALPHA);
require_login(null, false);
$target = ($USER->auth === 'webos' && !\core\session\manager::is_loggedinas())
    ? \auth_webos\membership::target($context, $kind) : null;
if (!$target) {
    throw new moodle_exception('nopermissions', 'error', '', get_string('addclassmember', 'auth_webos'));
}

$url = new moodle_url('/auth/webos/add.php', ['contextid' => $context->id, 'kind' => $kind]);
$catalog = new moodle_url('/auth/webos/classes.php');
$title = get_string('add' . $kind, 'auth_webos');
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_title($title);
$PAGE->set_heading($context->get_context_name());
$form = new \auth_webos\form\add_member($url, ['kind' => $kind]);
$error = null;
if ($form->is_cancelled()) {
    redirect($catalog);
}
if ($data = $form->get_data()) {
    require_sesskey();
    $username = core_text::strtolower($data->username);
    $identity = \auth_webos\bridge::request('lookup', ['username' => $username]);
    if (!$identity['subject']) {
        $error = get_string('accountmissing', 'auth_webos');
    } else {
        $user = \auth_webos\account::provision($identity['subject'], $identity['username']);
        [$roleid, $instance] = $target;
        if ($instance) {
            // Preserve an existing enrollment's dates and status when adding a role.
            $existing = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $user->id]);
            if ($existing && $existing->status != ENROL_USER_ACTIVE) {
                $error = get_string('accountenrolmentsuspended', 'auth_webos');
            } else {
                enrol_get_plugin('manual')->enrol_user(
                    $instance, $user->id, $roleid, $existing->timestart ?? 0, $existing->timeend ?? 0,
                );
            }
        } else {
            role_assign($roleid, $user->id, $context->id);
        }
        if ($error === null) {
            $notice = get_string('accountadded', 'auth_webos', s($identity['username']));
            redirect($catalog, $notice, null, \core\output\notification::NOTIFY_SUCCESS);
        }
    }
}
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag('p', get_string($kind === 'student' ? 'studenthelp' :
    ($context->contextlevel === CONTEXT_COURSECAT ? 'creatorhelp' : 'instructorhelp'), 'auth_webos'));
if ($error) {
    echo $OUTPUT->notification($error, \core\output\notification::NOTIFY_ERROR);
}
$form->display();
echo $OUTPUT->footer();
