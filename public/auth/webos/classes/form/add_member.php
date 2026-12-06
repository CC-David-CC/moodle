<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace auth_webos\form;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');

final class add_member extends \moodleform {
    protected function definition(): void {
        $form = $this->_form;
        $form->addElement('text', 'username', get_string('webosusername', 'auth_webos'), ['maxlength' => 100]);
        $form->setType('username', PARAM_RAW_TRIMMED);
        $form->addRule('username', null, 'required', null, 'client');
        $this->add_action_buttons(true, get_string('add' . $this->_customdata['kind'], 'auth_webos'));
    }
}
