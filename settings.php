<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Admin settings for local_h5pfilepicker.
 *
 * @package    local_h5pfilepicker
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_h5pfilepicker', get_string('pluginname', 'local_h5pfilepicker'));

    $settings->add(new admin_setting_configcheckbox(
        'local_h5pfilepicker/enabled',
        get_string('enabled', 'local_h5pfilepicker'),
        get_string('enabled_desc', 'local_h5pfilepicker'),
        1
    ));

    $ADMIN->add('localplugins', $settings);
}
