<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__ . '/../../config.php');

require_login(null, false);
if ($USER->auth !== 'webos') {
    throw new moodle_exception('unavailable', 'auth_webos');
}
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/auth/webos/classes.php');
$title = get_string('browseclasses', 'auth_webos');
$PAGE->set_title($title);
$PAGE->set_heading($title);
echo $OUTPUT->header();

$open = [];
$management = [];
$self = enrol_is_enabled('self') ? enrol_get_plugin('self') : null;
$categories = core_course_category::get_all();
foreach ($categories as $category) {
    if (!$category->is_uservisible()) {
        continue;
    }
    $rows = [];
    $categorycontext = context_coursecat::instance($category->id);
    if (\auth_webos\membership::target($categorycontext, 'instructor')) {
        $url = new moodle_url('/auth/webos/add.php', ['contextid' => $categorycontext->id, 'kind' => 'instructor']);
        $rows[] = html_writer::link($url, get_string('addcoursecreator', 'auth_webos'), ['class' => 'btn btn-outline-primary']);
    }
    $visible = [];
    foreach ($category->get_courses() as $course) {
        $context = context_course::instance($course->id);
        $view = new moodle_url('/course/view.php', ['id' => $course->id]);
        $name = format_string($course->fullname, true, ['context' => $context]);
        if ($self && $category->visible && $course->visible && !is_enrolled($context, null, '', true)) {
            foreach (enrol_get_instances($course->id, true) as $instance) {
                if ($instance->enrol !== 'self' || $instance->password || $self->can_self_enrol($instance) !== true) {
                    continue;
                }
                $join = new moodle_url('/enrol/index.php', ['id' => $course->id]);
                $summary = content_to_text($course->summary, $course->summaryformat);
                $visible[] = html_writer::tag('div',
                    html_writer::tag('h3', $name, ['class' => 'h5']) .
                    html_writer::tag('p', s(core_text::substr($summary, 0, 320))) .
                    html_writer::link($join, get_string('joinclass', 'auth_webos'), [
                        'class' => 'btn btn-primary', 'aria-label' => get_string('joinclass', 'auth_webos') . ' ' . s($course->fullname),
                    ]), ['class' => 'border rounded p-3 mb-3']);
                break;
            }
        }
        $actions = [];
        foreach (['instructor', 'student'] as $kind) {
            if (\auth_webos\membership::target($context, $kind)) {
                $url = new moodle_url('/auth/webos/add.php', ['contextid' => $context->id, 'kind' => $kind]);
                $actions[] = html_writer::link($url, get_string('add' . $kind, 'auth_webos'), ['class' => 'btn btn-outline-primary']);
            }
        }
        if ($actions) {
            $rows[] = html_writer::tag('p', html_writer::link($view, $name) . ' ' . implode(' ', $actions), ['class' => 'mt-3']);
        }
    }
    $heading = html_writer::tag('h2', $category->get_formatted_name(), ['class' => 'h4 mt-4']);
    if ($visible) {
        $open[] = $heading . implode('', $visible);
    }
    if ($rows) {
        $management[] = $heading . implode('', $rows);
    }
}
echo $open ? implode('', $open) : html_writer::tag('p', get_string('noopenclasses', 'auth_webos'));
if ($management) {
    echo $OUTPUT->heading(get_string('manageenrollment', 'auth_webos'), 2, 'mt-5');
    echo implode('', $management);
}
echo $OUTPUT->footer();
