<?php
// SPDX-License-Identifier: GPL-3.0-or-later
if (PHP_SAPI !== 'cli') {
    exit(1);
}
define('CLI_SCRIPT', true);
require_once(__DIR__ . '/../config.php');
require_once($CFG->dirroot . '/repository/lib.php');
\core\plugininfo\auth::enable_plugin('webos', 1);
$repo = repository::get_type_by_typename('webos');
if (!$repo) {
    (new repository_type('webos', [], true))->create();
} else if (!$repo->get_visible()) {
    $repo->update_visibility(true);
}
set_config('forcelogin', 1);
set_config('enablemycourses', 1);
set_config('guestloginbutton', 0);
set_config('registerauth', '');
