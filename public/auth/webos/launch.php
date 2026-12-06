<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__ . '/../../config.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_ORIGIN'] ?? '') !== $CFG->webosdesktoporigin
        || !is_enabled_auth('webos')) {
    throw new moodle_exception('unavailable', 'auth_webos');
}
$ticket = required_param('ticket', PARAM_RAW);
if (!preg_match('/^[A-Za-z0-9_-]{43}$/D', $ticket)) {
    throw new moodle_exception('unavailable', 'auth_webos');
}
$grant = \auth_webos\bridge::request('exchange', ['ticket' => $ticket]);
$subject = $grant['subject'];
if (!preg_match('/^user:([0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12})$/D', $subject, $matches)) {
    throw new moodle_exception('unavailable', 'auth_webos');
}
$username = 'webos-' . $matches[1];
$lock = \core\lock\lock_config::get_lock_factory('auth_webos')->get_lock($username, 10);
if (!$lock) {
    throw new moodle_exception('unavailable', 'auth_webos');
}
try {
    $user = get_complete_user_data('username', $username, $CFG->mnet_localhost_id);
    if (!$user) {
        $record = (object)['username' => $username, 'auth' => 'webos', 'idnumber' => $subject,
            'mnethostid' => $CFG->mnet_localhost_id, 'confirmed' => 1, 'password' => AUTH_PASSWORD_NOT_CACHED,
            'firstname' => $grant['username'], 'lastname' => 'WebOS', 'emailstop' => 1,
            'email' => $matches[1] . '@webos.invalid', 'lang' => $CFG->lang];
        $id = \core\user::create_user($record, false);
        $user = get_complete_user_data('id', $id);
    }
    if ($user->auth !== 'webos' || $user->idnumber !== $subject || $user->suspended || $user->deleted) {
        throw new moodle_exception('unavailable', 'auth_webos');
    }
} finally {
    $lock->release();
}
if (isloggedin() && $USER->id != $user->id) {
    \core\session\manager::terminate_current();
}
complete_user_login($user);
$SESSION->webosbridge = $grant['session'];
redirect(new moodle_url('/my/courses.php'));
