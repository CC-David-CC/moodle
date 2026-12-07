<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__ . '/../../config.php');
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
// With Referrer-Policy: no-referrer, browsers serialize a form navigation's origin as null.
$privatelaunch = $origin === 'null' && ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'same-origin';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($origin !== $CFG->webosdesktoporigin && !$privatelaunch)
        || !is_enabled_auth('webos')) {
    throw new moodle_exception('unavailable', 'auth_webos');
}
$ticket = required_param('ticket', PARAM_RAW);
if (!preg_match('/^[A-Za-z0-9_-]{43}$/D', $ticket)) {
    throw new moodle_exception('unavailable', 'auth_webos');
}
$grant = \auth_webos\bridge::request('exchange', ['ticket' => $ticket]);
$user = \auth_webos\account::provision($grant['subject'], $grant['username']);
if (isloggedin() && $USER->id != $user->id) {
    \core\session\manager::terminate_current();
}
complete_user_login($user);
$SESSION->webosbridge = $grant['session'];
// Direct sign-in can resume a Moodle page saved by require_login().
if (optional_param('directlogin', false, PARAM_BOOL) && !empty($SESSION->wantsurl)) {
    $returnurl = $SESSION->wantsurl;
    unset($SESSION->wantsurl);
    if (str_starts_with($returnurl, $CFG->wwwroot . '/') &&
            !str_starts_with($returnurl, $CFG->wwwroot . '/login/') &&
            !str_starts_with($returnurl, $CFG->wwwroot . '/auth/webos/signin.html') &&
            !str_starts_with($returnurl, $CFG->wwwroot . '/auth/webos/launch.php')) {
        redirect(new moodle_url($returnurl));
    }
}
redirect(new moodle_url('/my/courses.php'));
