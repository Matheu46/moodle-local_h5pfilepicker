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
 * Unit tests for local_h5pfilepicker\hook_callbacks.
 *
 * @package    local_h5pfilepicker
 * @category   test
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_h5pfilepicker\hook_callbacks
 */
final class hook_callbacks_test extends \advanced_testcase {
    /** @var array Backup of $_GET superglobal. */
    private array $originalget = [];

    /**
     * Save $_GET before each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->originalget = $_GET;
        $_GET = [];
    }

    /**
     * Restore $_GET after each test.
     */
    protected function tearDown(): void {
        $_GET = $this->originalget;
        parent::tearDown();
    }

    /**
     * Execute the before_footer_html_generation hook callback and return the generated HTML.
     *
     * @return string
     */
    private function run_hook(): string {
        global $PAGE;

        $renderer = $PAGE->get_renderer('core');
        $hook = new before_footer_html_generation($renderer);
        hook_callbacks::before_footer_html_generation($hook);

        return $hook->get_output();
    }

    /**
     * Extract and decode the JSON configuration from the rendered hook HTML.
     *
     * @param string $html Hook output HTML.
     * @return array
     */
    private function extract_config(string $html): array {
        $this->assertStringContainsString('id="local-h5pfilepicker-config"', $html);
        $matched = preg_match('/data-config="([^"]+)"/', $html, $matches);
        $this->assertSame(1, $matched, 'Expected data-config attribute in hook output.');

        $decoded = json_decode(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'), true);
        $this->assertIsArray($decoded);

        return $decoded;
    }

    /**
     * Ensure nothing is injected on regular Moodle pages.
     */
    public function test_does_not_inject_on_non_h5p_pages(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();

        $PAGE->set_url(new \moodle_url('/course/view.php', ['id' => 1]));
        $PAGE->set_context(\context_system::instance());

        $this->assertSame('', $this->run_hook());
    }

    /**
     * Ensure nothing is injected when the user is not logged in or is a guest.
     */
    public function test_does_not_inject_for_guest_or_logged_out_user(): void {
        global $PAGE;

        $this->resetAfterTest();

        $PAGE->set_url(new \moodle_url('/h5p/edit.php'));
        $PAGE->set_context(\context_system::instance());

        $this->setUser(null);
        $this->assertSame('', $this->run_hook());

        $this->setGuestUser();
        $this->assertSame('', $this->run_hook());
    }

    /**
     * Ensure nothing is injected when the plugin is disabled in settings.
     */
    public function test_does_not_inject_when_disabled(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enabled', 0, 'local_h5pfilepicker');

        $PAGE->set_url(new \moodle_url('/h5p/edit.php'));
        $PAGE->set_context(\context_system::instance());

        $this->assertSame('', $this->run_hook());
    }

    /**
     * Ensure configuration is injected on /h5p/edit.php.
     */
    public function test_injects_config_on_h5p_edit_page(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();

        $context = \context_system::instance();
        $PAGE->set_url(new \moodle_url('/h5p/edit.php'));
        $PAGE->set_context($context);

        $html = $this->run_hook();
        $config = $this->extract_config($html);

        foreach (['image', 'audio', 'video', 'file'] as $type) {
            $this->assertArrayHasKey($type, $config);
            $this->assertSame($context->id, $config[$type]['context']['id']);
            $this->assertSame('editor', $config[$type]['env']);
            $this->assertNotEmpty($config[$type]['itemid']);
            $this->assertArrayHasKey('repositories', $config[$type]);
        }
    }

    /**
     * Ensure configuration is injected on /contentbank/edit.php when plugin=h5p, and skipped for other plugins.
     */
    public function test_contentbank_edit_page_by_plugin_param(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();

        $PAGE->set_url(new \moodle_url('/contentbank/edit.php', ['plugin' => 'h5p']));
        $PAGE->set_context(\context_system::instance());

        $_GET['plugin'] = 'h5p';
        $html = $this->run_hook();
        $config = $this->extract_config($html);
        $this->assertArrayHasKey('image', $config);

        $_GET['plugin'] = 'other';
        $this->assertSame('', $this->run_hook());
    }

    /**
     * Ensure /contentbank/edit.php?id=... checks the contentbank_content record type.
     */
    public function test_contentbank_edit_page_by_content_id(): void {
        global $DB, $PAGE, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();

        $context = \context_system::instance();
        $now = time();

        $h5pid = $DB->insert_record('contentbank_content', (object) [
            'name' => 'Sample H5P',
            'contenttype' => 'contenttype_h5p',
            'contextid' => $context->id,
            'visibility' => 1,
            'instanceid' => 0,
            'configdata' => '',
            'usercreated' => $USER->id,
            'usermodified' => $USER->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $otherid = $DB->insert_record('contentbank_content', (object) [
            'name' => 'Other Content',
            'contenttype' => 'contenttype_other',
            'contextid' => $context->id,
            'visibility' => 1,
            'instanceid' => 0,
            'configdata' => '',
            'usercreated' => $USER->id,
            'usermodified' => $USER->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $PAGE->set_url(new \moodle_url('/contentbank/edit.php', ['id' => $h5pid]));
        $PAGE->set_context($context);

        $_GET['id'] = $h5pid;
        $html = $this->run_hook();
        $config = $this->extract_config($html);
        $this->assertArrayHasKey('file', $config);

        $_GET['id'] = $otherid;
        $_GET['plugin'] = 'h5p';
        $this->assertSame('', $this->run_hook());
    }

    /**
     * Ensure /course/modedit.php?add=hvp injects config and other modules are skipped.
     */
    public function test_mod_hvp_add_page(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();

        $PAGE->set_url(new \moodle_url('/course/modedit.php', ['add' => 'hvp']));
        $PAGE->set_context(\context_system::instance());

        $_GET['add'] = 'hvp';
        $html = $this->run_hook();
        $config = $this->extract_config($html);
        $this->assertArrayHasKey('image', $config);

        $_GET['add'] = 'forum';
        $this->assertSame('', $this->run_hook());
    }

    /**
     * Ensure /course/modedit.php?update=... checks the course module type without requiring mod_hvp tables.
     */
    public function test_mod_hvp_update_page(): void {
        global $DB, $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);

        $hvpmoduleid = $DB->get_field('modules', 'id', ['name' => 'hvp']);
        if (!$hvpmoduleid) {
            $hvpmoduleid = $DB->insert_record('modules', (object) [
                'name' => 'hvp',
                'cron' => 0,
                'lastcron' => 0,
                'visible' => 1,
            ]);
        }
        $forummoduleid = $DB->get_field('modules', 'id', ['name' => 'forum'], MUST_EXIST);

        $hvpcmid = $DB->insert_record('course_modules', (object) [
            'course' => $course->id,
            'module' => $hvpmoduleid,
            'instance' => 1,
            'section' => 0,
            'added' => time(),
        ]);

        $forumcmid = $DB->insert_record('course_modules', (object) [
            'course' => $course->id,
            'module' => $forummoduleid,
            'instance' => 1,
            'section' => 0,
            'added' => time(),
        ]);

        $PAGE->set_url(new \moodle_url('/course/modedit.php', ['update' => $hvpcmid]));
        $PAGE->set_context($context);

        $_GET['update'] = $hvpcmid;
        $html = $this->run_hook();
        $config = $this->extract_config($html);
        $this->assertArrayHasKey('video', $config);

        $_GET['update'] = $forumcmid;
        $_GET['add'] = 'hvp';
        $this->assertSame('', $this->run_hook());
    }
}
