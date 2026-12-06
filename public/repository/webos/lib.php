<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();

class repository_webos extends repository {
    public function check_login() {
        global $USER, $SESSION;
        return ($USER->auth ?? '') === 'webos' && !empty($SESSION->webosbridge);
    }

    public function supported_returntypes() {
        return FILE_INTERNAL;
    }

    public function get_listing($path = '', $page = '') {
        global $OUTPUT;
        $response = \auth_webos\bridge::request('list', ['path' => $path]);
        $crumbs = [['name' => get_string('pluginname', 'repository_webos'), 'path' => '']];
        $prefix = '';
        foreach (array_filter(explode('/', $path), 'strlen') as $folder) {
            $prefix = ltrim($prefix . '/' . $folder, '/');
            $crumbs[] = ['name' => $folder, 'path' => $prefix];
        }
        $items = [];
        foreach ($response['files'] as $file) {
            $row = ['title' => $file['name']];
            if ($file['directory']) {
                $row += ['path' => $file['path'], 'children' => [], 'thumbnail' => $OUTPUT->image_url('f/folder')->out(false)];
            } else {
                $source = ['path' => $file['path'], 'revision' => $file['acceptedRevision'], 'sha256' => $file['sha256']];
                $row += ['source' => base64_encode(json_encode($source, JSON_THROW_ON_ERROR)), 'size' => $file['bytes'],
                    'thumbnail' => $OUTPUT->image_url(file_extension_icon($file['name']))->out(false)];
            }
            $items[] = $row;
        }
        return ['list' => $items, 'dynload' => true, 'nologin' => true, 'nosearch' => true, 'path' => $crumbs];
    }

    private function decode_source($source): array {
        $file = json_decode(base64_decode($source, true), true, flags: JSON_THROW_ON_ERROR);
        if (!is_string($file['path']) || !preg_match('/^[a-f0-9-]{36}\.[1-9][0-9]*$/D', $file['revision'])
                || !preg_match('/^[a-f0-9]{64}$/D', $file['sha256'])) {
            throw new repository_exception('invalidparams', 'repository');
        }
        return array_intersect_key($file, array_flip(['path', 'revision', 'sha256']));
    }

    public function get_file_source_info($source) {
        global $USER;
        return json_encode(['webosowner' => $USER->idnumber] + $this->decode_source($source), JSON_THROW_ON_ERROR);
    }

    public function get_file($source, $title = '') {
        $file = $this->decode_source($source);
        $content = \auth_webos\bridge::request('copy', $file, true);
        if (!hash_equals($file['sha256'], hash('sha256', $content))) {
            throw new repository_exception('cannotdownload', 'repository');
        }
        $local = make_request_directory() . '/submission';
        if (file_put_contents($local, $content) !== strlen($content)) {
            throw new repository_exception('cannotdownload', 'repository');
        }
        return ['path' => $local, 'url' => ''];
    }
}
