<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_h5pthemer;

use advanced_testcase;
use core\hook\output\before_footer_html_generation;
use moodle_url;
use PHPUnit\Framework\Attributes\CoversClass;

// phpcs:disable moodle.PHPUnit.TestCaseCovers.Missing

/**
 * Unit tests for hook callbacks of local_h5pthemer.
 *
 * @package     local_h5pthemer
 * @category    test
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_h5pthemer\hook_callbacks::class)]
final class hook_callbacks_test extends advanced_testcase {
    /**
     * Setup before each test.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Test before_footer_html_generation loads the themer AMD module on content pages.
     */
    public function test_before_footer_html_generation_loads_themer(): void {
        global $PAGE, $COURSE;

        $course = $this->getDataGenerator()->create_course();

        $PAGE->set_url(new moodle_url('/course/view.php', ['id' => $course->id]));
        $PAGE->set_course($course);
        $PAGE->set_pagelayout('course');

        $renderer = $PAGE->get_renderer('core');
        $hook = new before_footer_html_generation($renderer);
        hook_callbacks::before_footer_html_generation($hook);

        $footerhtml = $PAGE->requires->get_end_code();

        $this->assertStringContainsString('local_h5pthemer/themer', $footerhtml);
        $this->assertStringContainsString('init', $footerhtml);
        $this->assertStringContainsString((string)$course->id, $footerhtml);
    }

    /**
     * Test before_footer_html_generation does not load themer on admin pages.
     */
    public function test_before_footer_html_generation_excluded_on_admin(): void {
        global $PAGE, $COURSE;

        $course = $this->getDataGenerator()->create_course();
        $COURSE = $course;

        $PAGE->set_url(new moodle_url('/admin/settings.php'));
        $PAGE->set_pagelayout('admin');

        $renderer = $PAGE->get_renderer('core');
        $hook = new before_footer_html_generation($renderer);
        hook_callbacks::before_footer_html_generation($hook);

        $footerhtml = $PAGE->requires->get_end_code();
        $this->assertStringNotContainsString('local_h5pthemer/themer', $footerhtml);
    }
}
