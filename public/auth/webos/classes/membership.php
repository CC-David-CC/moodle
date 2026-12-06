<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace auth_webos;

final class membership {
    /**
     * Return the Moodle role and enrollment instance that the acting user can use in this scope.
     */
    public static function target(\context $context, string $kind): ?array {
        global $DB;
        if ($kind === 'instructor' && $context->contextlevel === CONTEXT_COURSECAT) {
            $role = 'coursecreator';
        } else if ($context->contextlevel === CONTEXT_COURSE && $context->instanceid != SITEID) {
            $role = ['instructor' => 'editingteacher', 'student' => 'student'][$kind] ?? null;
        } else {
            return null;
        }
        if (!$role) {
            return null;
        }
        $roleid = $DB->get_field('role', 'id', ['shortname' => $role]);
        if (!$roleid || !has_capability('moodle/role:assign', $context)
                || !array_key_exists($roleid, get_assignable_roles($context))) {
            return null;
        }
        if ($context->contextlevel === CONTEXT_COURSECAT) {
            return [(int)$roleid, null];
        }
        if (!enrol_is_enabled('manual') || !has_capability('enrol/manual:enrol', $context)) {
            return null;
        }
        foreach (enrol_get_instances($context->instanceid, true) as $instance) {
            if ($instance->enrol === 'manual') {
                return [(int)$roleid, $instance];
            }
        }
        return null;
    }
}
