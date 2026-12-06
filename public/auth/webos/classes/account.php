<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace auth_webos;

final class account {
    /** Link Moodle profiles to the immutable Accounts subject, including before first launch. */
    public static function provision(string $subject, string $displayname): \stdClass {
        global $CFG;
        if (!preg_match('/^user:([0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12})$/D', $subject, $match)) {
            throw new \moodle_exception('unavailable', 'auth_webos');
        }

        $username = 'webos-' . $match[1];
        $lock = \core\lock\lock_config::get_lock_factory('auth_webos')->get_lock($username, 10);
        if (!$lock) {
            throw new \moodle_exception('unavailable', 'auth_webos');
        }
        try {
            $user = get_complete_user_data('username', $username, $CFG->mnet_localhost_id);
            if (!$user) {
                $record = (object)[
                    'username' => $username,
                    'auth' => 'webos',
                    'idnumber' => $subject,
                    'mnethostid' => $CFG->mnet_localhost_id,
                    'confirmed' => 1,
                    'password' => AUTH_PASSWORD_NOT_CACHED,
                    'firstname' => $displayname,
                    'lastname' => 'WebOS',
                    'emailstop' => 1,
                    'email' => $match[1] . '@webos.invalid',
                    'lang' => $CFG->lang,
                ];
                $id = \core\user::create_user($record, false);
                $user = get_complete_user_data('id', $id);
            }
            if ($user->auth !== 'webos' || $user->idnumber !== $subject || $user->suspended || $user->deleted) {
                throw new \moodle_exception('unavailable', 'auth_webos');
            }
            return $user;
        } finally {
            $lock->release();
        }
    }
}
