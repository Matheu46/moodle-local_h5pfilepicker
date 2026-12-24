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

namespace local_h5pfilepicker;

use core\hook\output\before_footer_html_generation;

/**
 * Hook callbacks class.
 *
 * @package    local_h5pfilepicker
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Inject Moodle File Picker configuration and AMD bridge on H5P editor pages.
     *
     * @param before_footer_html_generation $hook
     * @return void
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        global $CFG, $PAGE;

        $iscli = defined('CLI_SCRIPT') && CLI_SCRIPT && (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST);
        if (during_initial_install() || (defined('AJAX_SCRIPT') && AJAX_SCRIPT) || $iscli) {
            return;
        }

        if (!isloggedin() || isguestuser()) {
            return;
        }

        if (!self::is_h5p_editor_page()) {
            return;
        }

        $enabled = get_config('local_h5pfilepicker', 'enabled');
        if ($enabled !== false && empty($enabled)) {
            return;
        }

        require_once($CFG->libdir . '/filelib.php');
        require_once($CFG->dirroot . '/repository/lib.php');

        $context = $PAGE->context;
        if (empty($context)) {
            $context = \context_system::instance();
        }

        $draftitemid = file_get_unused_draft_itemid();
        $coursemaxbytes = !empty($PAGE->course->maxbytes) ? $PAGE->course->maxbytes : 0;
        $maxbytes = get_max_upload_file_size($CFG->maxbytes, $coursemaxbytes);

        $types = [
            'image' => ['web_image'],
            'audio' => ['web_audio'],
            'video' => ['web_video'],
            'file' => '*',
        ];

        $fpoptions = [];
        foreach ($types as $key => $acceptedtypes) {
            $args = new \stdClass();
            $args->accepted_types = $acceptedtypes;
            $args->return_types = FILE_INTERNAL;
            $args->context = $context;
            $args->env = 'filepicker';

            $options = initialise_filepicker($args);
            $options->context = (object) ['id' => $context->id];
            $options->client_id = uniqid('local_h5pfilepicker_' . $key . '_');
            $options->maxbytes = $maxbytes;
            $options->areamaxbytes = FILE_AREA_MAX_BYTES_UNLIMITED;
            $options->env = 'editor';
            $options->itemid = $draftitemid;

            $fpoptions[$key] = $options;
        }

        $hook->add_html(\html_writer::div('', '', [
            'id' => 'local-h5pfilepicker-config',
            'data-config' => json_encode($fpoptions),
            'hidden' => 'hidden',
        ]));

        $PAGE->requires->js_call_amd('local_h5pfilepicker/editor_bridge', 'init');
    }

    /**
     * Check whether the current page renders the standard H5P editor.
     *
     * @return bool
     */
    private static function is_h5p_editor_page(): bool {
        global $DB, $PAGE;

        if (!$PAGE->has_set_url()) {
            return false;
        }

        $path = $PAGE->url->get_path();

        if (str_ends_with($path, '/h5p/edit.php')) {
            return true;
        }

        if (str_ends_with($path, '/contentbank/edit.php')) {
            $id = optional_param('id', 0, PARAM_INT);
            if ($id > 0) {
                $contenttype = $DB->get_field('contentbank_content', 'contenttype', ['id' => $id]);
                return $contenttype === 'contenttype_h5p';
            }

            $plugin = optional_param('plugin', '', PARAM_PLUGIN);
            return $plugin === 'h5p';
        }

        if (str_ends_with($path, '/course/modedit.php')) {
            $update = optional_param('update', 0, PARAM_INT);
            if ($update > 0) {
                $modulename = $DB->get_field_sql(
                    'SELECT md.name
                       FROM {modules} md
                       JOIN {course_modules} cm ON cm.module = md.id
                      WHERE cm.id = :cmid',
                    ['cmid' => $update]
                );
                return $modulename === 'hvp';
            }

            $add = optional_param('add', '', PARAM_PLUGIN);
            return $add === 'hvp';
        }

        return false;
    }
}
