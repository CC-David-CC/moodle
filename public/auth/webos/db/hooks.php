<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core_enrol\hook\after_user_enrolled::class,
        'callback' => \auth_webos\membership::class . '::activate_self_enrollment',
    ],
];
