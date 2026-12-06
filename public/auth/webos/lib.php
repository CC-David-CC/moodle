<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

function auth_webos_after_require_login(): void {
    global $USER;
    if (CLI_SCRIPT || ($USER->auth ?? '') !== 'webos') {
        return;
    }
    static $checked = null;
    if ($checked === $USER->id) {
        return;
    }
    $identity = \auth_webos\bridge::request('session', []);
    if ($identity['subject'] !== $USER->idnumber) {
        throw new moodle_exception('unavailable', 'auth_webos');
    }
    $checked = $USER->id;
}
