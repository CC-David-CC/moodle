<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace auth_webos;

final class bridge {
    /** The desktop bearer never enters Moodle's browser session cookie. */
    public static function request(string $action, array $params, bool $binary = false): mixed {
        global $CFG, $SESSION;
        if ($action !== 'exchange') {
            $params['session'] = $SESSION->webosbridge ?? '';
        }
        $secret = trim(file_get_contents($CFG->webosbridgekey));
        $url = 'http://127.0.0.1:' . (int)$CFG->webosbridgeport . '/' . $action;
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($params, JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $secret],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_PROXY => '',
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 45,
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($status === 409) {
            throw new \moodle_exception('revisionchanged', 'auth_webos');
        }
        if ($status !== 200 || !is_string($body)) {
            throw new \moodle_exception('unavailable', 'auth_webos');
        }
        return $binary ? $body : json_decode($body, true, flags: JSON_THROW_ON_ERROR);
    }
}
