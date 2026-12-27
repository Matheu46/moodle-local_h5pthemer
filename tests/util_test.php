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
use local_h5pthemer\util;
use PHPUnit\Framework\Attributes\CoversClass;

// phpcs:disable moodle.PHPUnit.TestCaseCovers.Missing

/**
 * Unit tests for util class (JSON and CSS sanitization).
 *
 * @package     local_h5pthemer
 * @category    test
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\local_h5pthemer\util::class)]
final class util_test extends advanced_testcase {
    /**
     * Test clean_css_color with valid color formats.
     */
    public function test_clean_css_color_valid_formats(): void {
        // Hex formats.
        $this->assertEquals('#fff', util::clean_css_color('#FFF'));
        $this->assertEquals('#123456', util::clean_css_color('#123456'));
        $this->assertEquals('#12345678', util::clean_css_color('#12345678'));
        $this->assertEquals('#abcd', util::clean_css_color('#ABCD'));

        // RGB / RGBA formats.
        $this->assertEquals('rgb(255, 0, 0)', util::clean_css_color('rgb(255, 0, 0)'));
        $this->assertEquals('rgba(0, 128, 255, 0.5)', util::clean_css_color('rgba(0, 128, 255, 0.5)'));

        // HSL / HSLA formats.
        $this->assertEquals('hsl(120, 100%, 50%)', util::clean_css_color('hsl(120, 100%, 50%)'));
        $this->assertEquals('hsla(120, 100%, 50%, 0.8)', util::clean_css_color('hsla(120, 100%, 50%, 0.8)'));

        // Named colors.
        $this->assertEquals('transparent', util::clean_css_color('transparent'));
        $this->assertEquals('rebeccapurple', util::clean_css_color('RebeccaPurple'));
        $this->assertEquals('white', util::clean_css_color(' White '));
    }

    /**
     * Test clean_css_color rejects invalid or malicious values.
     */
    public function test_clean_css_color_rejects_malicious_inputs(): void {
        // CSS injection attempts.
        $this->assertNull(util::clean_css_color('red; } body { background: black; }'));
        $this->assertNull(util::clean_css_color('#fff; color: red'));
        $this->assertNull(util::clean_css_color('url(https://attacker.com/leak)'));
        $this->assertNull(util::clean_css_color('expression(alert(1))'));
        $this->assertNull(util::clean_css_color('@import "evil.css"'));

        // XSS and HTML tags.
        $this->assertNull(util::clean_css_color('</style><script>alert(1)</script>'));
        $this->assertNull(util::clean_css_color('javascript:alert(1)'));

        // Invalid hex lengths / characters.
        $this->assertNull(util::clean_css_color('#12345')); // 5 chars
        $this->assertNull(util::clean_css_color('#gggggg'));
        $this->assertNull(util::clean_css_color('notacolor123'));
        $this->assertNull(util::clean_css_color(''));
    }

    /**
     * Test is_valid_css_variable_name.
     */
    public function test_is_valid_css_variable_name(): void {
        $this->assertTrue(util::is_valid_css_variable_name('--h5p-theme-main-cta-base'));
        $this->assertTrue(util::is_valid_css_variable_name('--h5p-theme-secondary-cta-base'));
        $this->assertTrue(util::is_valid_css_variable_name('--h5p-theme-alternative-base'));
        $this->assertTrue(util::is_valid_css_variable_name('--h5p-theme-background'));
        $this->assertTrue(util::is_valid_css_variable_name('--h5p-theme-custom-1'));

        // Invalid names.
        $this->assertFalse(util::is_valid_css_variable_name('color'));
        $this->assertFalse(util::is_valid_css_variable_name('--other-var'));
        $this->assertFalse(util::is_valid_css_variable_name('--h5p-theme-var;'));
        $this->assertFalse(util::is_valid_css_variable_name('--h5p-theme-var {'));
        $this->assertFalse(util::is_valid_css_variable_name('<script>'));
    }

    /**
     * Test validate_theme_json with valid JSON.
     */
    public function test_validate_theme_json_valid(): void {
        $validjson = json_encode([
            'theme' => 'daylight',
            'density' => 'large',
            'colors' => [
                '--h5p-theme-main-cta-base' => '#1a73e8',
                '--h5p-theme-background' => '#ffffff',
            ],
        ]);
        $this->assertTrue(util::validate_theme_json($validjson));
        $this->assertTrue(util::validate_theme_json(''));
    }

    /**
     * Test validate_theme_json with malicious or invalid inputs.
     */
    public function test_validate_theme_json_invalid(): void {
        // Broken JSON syntax.
        $this->assertFalse(util::validate_theme_json('{invalid json}'));

        // Dangerous color payload.
        $attackjson = json_encode([
            'theme' => 'custom',
            'colors' => [
                '--h5p-theme-main-cta-base' => 'red; } body { display: none; }',
            ],
        ]);
        $this->assertFalse(util::validate_theme_json($attackjson));

        // Invalid variable name.
        $badvarjson = json_encode([
            'theme' => 'custom',
            'colors' => [
                'evil-variable' => '#ffffff',
            ],
        ]);
        $this->assertFalse(util::validate_theme_json($badvarjson));

        // Invalid density.
        $baddensityjson = json_encode([
            'theme' => 'daylight',
            'density' => 'huge',
        ]);
        $this->assertFalse(util::validate_theme_json($baddensityjson));
    }

    /**
     * Test clean_theme_config sanitizes bad values.
     */
    public function test_clean_theme_config_sanitization(): void {
        $raw = json_encode([
            'theme' => 'custom_theme',
            'density' => 'small',
            'colors' => [
                '--h5p-theme-main-cta-base' => '#FF0000',
                '--h5p-theme-secondary-cta-base' => 'blue',
                '--h5p-theme-malicious' => 'red; } body { display:none; }',
                'bad-key' => '#000000',
            ],
        ]);

        $cleaned = util::clean_theme_config($raw);
        $decoded = json_decode($cleaned, true);

        $this->assertEquals('custom_theme', $decoded['theme']);
        $this->assertEquals('small', $decoded['density']);
        $this->assertEquals('#ff0000', $decoded['colors']['--h5p-theme-main-cta-base']);
        $this->assertEquals('blue', $decoded['colors']['--h5p-theme-secondary-cta-base']);
        // Malicious entry and bad key must be stripped.
        $this->assertArrayNotHasKey('--h5p-theme-malicious', $decoded['colors']);
        $this->assertArrayNotHasKey('bad-key', $decoded['colors']);
    }

    /**
     * Test validate_presets_json and clean_presets_config.
     */
    public function test_presets_validation_and_sanitization(): void {
        $validpresets = json_encode([
            [
                'id' => 'my-preset',
                'name' => 'My Preset',
                'colors' => [
                    '--h5p-theme-main-cta-base' => '#123456',
                ],
            ],
        ]);
        $this->assertTrue(util::validate_presets_json($validpresets));

        // Malicious preset.
        $badpreset = json_encode([
            [
                'id' => 'bad<script>',
                'name' => 'Bad',
            ],
        ]);
        $this->assertFalse(util::validate_presets_json($badpreset));

        // Clean preset.
        $cleaned = util::clean_presets_config($validpresets);
        $decoded = json_decode($cleaned, true);
        $this->assertCount(1, $decoded);
        $this->assertEquals('my-preset', $decoded[0]['id']);
        $this->assertEquals('#123456', $decoded[0]['colors']['--h5p-theme-main-cta-base']);
    }

    /**
     * Test modern CSS values such as color-mix(), var(), and dimensions.
     */
    public function test_modern_css_values(): void {
        $colormix = 'color-mix(in srgb, var(--h5p-theme-main-cta-base), transparent 90%)';
        $this->assertEquals($colormix, util::clean_css_color($colormix));

        $varval = 'var(--h5p-theme-spacing-xl-primary-small)';
        $this->assertEquals($varval, util::clean_css_color($varval));

        $numberval = '0.6';
        $this->assertEquals('0.6', util::clean_css_color($numberval));

        $remval = '1.25rem';
        $this->assertEquals('1.25rem', util::clean_css_color($remval));

        // Full theme with generated variables.
        $fulltheme = json_encode([
            'theme' => 'lavender',
            'density' => 'large',
            'colors' => [
                '--h5p-theme-main-cta-base' => '#834DD5',
                '--h5p-theme-secondary-cta-base' => '#000000',
                '--h5p-theme-contrast-cta-light' => $colormix,
                '--h5p-theme-spacing-xl' => $varval,
                '--h5p-theme-scaling' => '0.6',
            ],
        ]);

        $this->assertTrue(util::validate_theme_json($fulltheme));
        $cleaned = util::clean_theme_config($fulltheme);
        $decoded = json_decode($cleaned, true);
        $this->assertEquals('lavender', $decoded['theme']);
        $this->assertEquals($colormix, $decoded['colors']['--h5p-theme-contrast-cta-light']);
    }

    /**
     * Test should_load_themer returns true for content pages and false for admin/auth/excluded pages.
     */
    public function test_should_load_themer(): void {
        // Course page: should load.
        $page = new \moodle_page();
        $page->set_url(new \moodle_url('/course/view.php', ['id' => 2]));
        $page->set_pagetype('course-view');
        $page->set_pagelayout('course');
        $this->assertTrue(util::should_load_themer($page));

        // H5P activity: should load.
        $page = new \moodle_page();
        $page->set_url(new \moodle_url('/mod/h5pactivity/view.php', ['id' => 5]));
        $page->set_pagetype('mod-h5pactivity-view');
        $page->set_pagelayout('incourse');
        $this->assertTrue(util::should_load_themer($page));

        // Embedded H5P: should load.
        $page = new \moodle_page();
        $page->set_url(new \moodle_url('/h5p/embed.php', ['url' => 'test']));
        $page->set_pagetype('h5p-embed');
        $page->set_pagelayout('embedded');
        $this->assertTrue(util::should_load_themer($page));

        // Admin page layout: should NOT load.
        $page = new \moodle_page();
        $page->set_url(new \moodle_url('/admin/settings.php'));
        $page->set_pagetype('admin-settings');
        $page->set_pagelayout('admin');
        $this->assertFalse(util::should_load_themer($page));

        // Login page: should NOT load.
        $page = new \moodle_page();
        $page->set_url(new \moodle_url('/login/index.php'));
        $page->set_pagetype('login-index');
        $page->set_pagelayout('login');
        $this->assertFalse(util::should_load_themer($page));

        // Course settings of our plugin: should NOT load.
        $page = new \moodle_page();
        $page->set_url(new \moodle_url('/local/h5pthemer/course_settings.php', ['id' => 2]));
        $page->set_pagetype('local-h5pthemer-course_settings');
        $page->set_pagelayout('course');
        $this->assertFalse(util::should_load_themer($page));
    }

    /**
     * Test should_load_themer respects the loading_scope setting when restricted to H5P pages only.
     */
    public function test_should_load_themer_h5p_only_scope(): void {
        $this->resetAfterTest();

        set_config('loading_scope', util::SCOPE_H5P_ONLY, 'local_h5pthemer');

        // Dedicated H5P pages: should load.
        $allowedpages = [
            ['/mod/h5pactivity/view.php', 'mod-h5pactivity-view', 'incourse'],
            ['/mod/hvp/view.php', 'mod-hvp-view', 'incourse'],
            ['/h5p/embed.php', 'h5p-embed', 'embedded'],
            ['/contentbank/view.php', 'contentbank-view', 'incourse'],
        ];
        foreach ($allowedpages as [$url, $pagetype, $layout]) {
            $page = new \moodle_page();
            $page->set_url(new \moodle_url($url));
            $page->set_pagetype($pagetype);
            $page->set_pagelayout($layout);
            $this->assertTrue(util::should_load_themer($page), "Expected to load on {$pagetype}");
        }

        // Non-H5P pages: should NOT load in h5p_only mode.
        $blockedpages = [
            ['/course/view.php', 'course-view', 'course'],
            ['/mod/forum/discuss.php', 'mod-forum-discuss', 'incourse'],
            ['/mod/quiz/attempt.php', 'mod-quiz-attempt', 'incourse'],
            ['/admin/settings.php', 'admin-settings', 'admin'],
        ];
        foreach ($blockedpages as [$url, $pagetype, $layout]) {
            $page = new \moodle_page();
            $page->set_url(new \moodle_url($url));
            $page->set_pagetype($pagetype);
            $page->set_pagelayout($layout);
            $this->assertFalse(util::should_load_themer($page), "Expected NOT to load on {$pagetype}");
        }

        // Switching back to SCOPE_ALL restores loading on course/forum pages.
        set_config('loading_scope', util::SCOPE_ALL, 'local_h5pthemer');
        $forumpage = new \moodle_page();
        $forumpage->set_url(new \moodle_url('/mod/forum/discuss.php'));
        $forumpage->set_pagetype('mod-forum-discuss');
        $forumpage->set_pagelayout('incourse');
        $this->assertTrue(util::should_load_themer($forumpage));
    }

    /**
     * Test get_inheritance_details when inheriting from site global.
     */
    public function test_get_inheritance_details_hierarchy(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        set_config('css_variables', json_encode(['theme' => 'mint']), 'local_h5pthemer');

        $generator = $this->getDataGenerator();
        $cat = $generator->create_category();
        $course = $generator->create_course(['category' => $cat->id]);

        $details = util::get_inheritance_details($course->id, null);

        $this->assertTrue($details['has_inheritance']);
        $this->assertEquals('mint', $details['effective_theme']);
        $this->assertCount(3, $details['levels']); // Should contain site global, category, and course levels.

        // Check Global Level.
        $global = $details['levels'][0];
        $this->assertEquals('site', $global['type']);
        $this->assertTrue($global['is_active_source']);
        $this->assertFalse($global['is_current']);
        $this->assertNotNull($global['edit_url']); // Admin user has an edit URL.

        // Check Course Level.
        $courselevel = end($details['levels']);
        $this->assertEquals('course', $courselevel['type']);
        $this->assertFalse($courselevel['is_active_source']);
        $this->assertTrue($courselevel['is_current']);
    }

    /**
     * Test get_inheritance_details when course overrides the theme.
     */
    public function test_get_inheritance_details_override_and_reset(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        set_config('css_variables', json_encode(['theme' => 'daylight']), 'local_h5pthemer');

        $generator = $this->getDataGenerator();
        $cat = $generator->create_category();
        $course = $generator->create_course(['category' => $cat->id]);

        // Create an override at the course level.
        $DB->insert_record('local_h5pthemer_course', [
            'courseid' => $course->id,
            'config' => json_encode(['theme' => 'sunset', 'custom_css' => 'body { color: red; }']),
        ]);

        $details = util::get_inheritance_details($course->id, null);

        $this->assertTrue($details['has_inheritance']);
        $this->assertEquals('sunset', $details['effective_theme']);
        $this->assertEquals(1, $details['total_css_sources']); // The course has custom CSS.

        // Check Course Level.
        $courselevel = end($details['levels']);
        $this->assertTrue($courselevel['is_active_source']);

        $this->assertTrue($details['can_reset']);
        $this->assertStringContainsString('reset_inheritance=1', $details['reset_url']);
    }

    /**
     * Test get_inheritance_details permissions for edit_urls.
     */
    public function test_get_inheritance_details_edit_urls_permissions(): void {
        global $DB;
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $cat = $generator->create_category();
        $course = $generator->create_course(['category' => $cat->id]);

        $teacher = $generator->create_user();
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');

        $this->setUser($teacher);

        $details = util::get_inheritance_details($course->id, null);

        $global = $details['levels'][0];
        $this->assertNull($global['edit_url']); // Teacher does not have moodle/site:config capability.

        // Check Category Level (index 1).
        $catlevel = $details['levels'][1];
        $this->assertNull($catlevel['edit_url']); // Teacher does not have moodle/category:manage capability.
    }

    /**
     * Test caching of resolved configurations.
     */
    public function test_resolved_config_caching(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $cache = \cache::make('local_h5pthemer', 'resolved_config');

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();

        // 1. Initially cache is empty.
        $this->assertFalse($cache->get((string)$course->id));

        // 2. Fetch config triggers resolution and caching.
        $config1 = util::get_resolved_config_for_course($course->id);

        $cached = $cache->get((string)$course->id);
        $this->assertNotFalse($cached);
        $this->assertEquals($config1, $cached);

        // 3. Directly manipulate the cache to verify it returns from cache without DB queries.
        $cache->set((string)$course->id, ['theme' => 'fake_theme_cached']);
        $config2 = util::get_resolved_config_for_course($course->id);
        $this->assertEquals('fake_theme_cached', $config2['theme']);

        // 4. Test purge method for specific course.
        util::purge_resolved_config_cache($course->id);
        $this->assertFalse($cache->get((string)$course->id));

        // 5. Test purge all.
        util::get_resolved_config_for_course($course->id);
        $this->assertNotFalse($cache->get((string)$course->id));
        util::purge_resolved_config_cache();
        $this->assertFalse($cache->get((string)$course->id));

        // 6. Test callback-safe wrapper purges all entries.
        util::get_resolved_config_for_course($course->id);
        $this->assertNotFalse($cache->get((string)$course->id));
        util::purge_all_resolved_config_cache();
        $this->assertFalse($cache->get((string)$course->id));
    }

    /**
     * Test that updating global plugin config via config log purges resolved_config cache.
     */
    public function test_config_log_created_purges_cache(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $cache = \cache::make('local_h5pthemer', 'resolved_config');
        $course = $this->getDataGenerator()->create_course();

        set_config('css_variables', json_encode(['theme' => 'daylight']), 'local_h5pthemer');
        $config1 = util::get_resolved_config_for_course($course->id);
        $this->assertEquals('daylight', $config1['theme']);
        $this->assertNotFalse($cache->get((string)$course->id));

        // Changing another plugin's config should NOT purge our cache.
        add_to_config_log('some_setting', 'old', 'new', 'local_other');
        $this->assertNotFalse($cache->get((string)$course->id));

        // Changing local_h5pthemer config MUST purge our cache.
        set_config('css_variables', json_encode(['theme' => 'dark']), 'local_h5pthemer');
        add_to_config_log('css_variables', '{"theme":"daylight"}', '{"theme":"dark"}', 'local_h5pthemer');
        $this->assertFalse($cache->get((string)$course->id));

        $config2 = util::get_resolved_config_for_course($course->id);
        $this->assertEquals('dark', $config2['theme']);
    }

    /**
     * Test that moving a subcategory to another parent category purges resolved_config cache.
     */
    public function test_course_category_moved_purges_cache(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        $cache = \cache::make('local_h5pthemer', 'resolved_config');
        $generator = $this->getDataGenerator();

        $parent1 = $generator->create_category();
        $parent2 = $generator->create_category();
        $subcat = $generator->create_category(['parent' => $parent1->id]);
        $course = $generator->create_course(['category' => $subcat->id]);

        $DB->insert_record('local_h5pthemer_category', [
            'categoryid' => $parent1->id,
            'config' => json_encode(['theme' => 'mint']),
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $DB->insert_record('local_h5pthemer_category', [
            'categoryid' => $parent2->id,
            'config' => json_encode(['theme' => 'sunset']),
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        // Initial resolution should inherit from parent1 and populate cache.
        $config1 = util::get_resolved_config_for_course($course->id);
        $this->assertEquals('mint', $config1['theme']);
        $this->assertNotFalse($cache->get((string)$course->id));

        // Move subcategory under parent2.
        $subcatobj = \core_course_category::get($subcat->id);
        $subcatobj->change_parent($parent2->id);

        // Cache must have been purged by the course_category_updated observer.
        $this->assertFalse($cache->get((string)$course->id));

        // Subsequent resolution must reflect parent2's theme.
        $config2 = util::get_resolved_config_for_course($course->id);
        $this->assertEquals('sunset', $config2['theme']);
    }

    /**
     * Test that reset_inheritance preserves admin-only custom_css for non-admins
     * and deletes it for admins.
     */
    public function test_reset_inheritance_protects_custom_css(): void {
        global $DB;
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $cat = $generator->create_category();
        $course = $generator->create_course(['category' => $cat->id]);
        $teacher = $generator->create_user();
        $generator->enrol_user($teacher->id, $course->id, 'editingteacher');

        set_config('css_variables', json_encode(['theme' => 'daylight']), 'local_h5pthemer');

        // Insert course config with both theme override and admin custom_css.
        $DB->insert_record('local_h5pthemer_course', [
            'courseid' => $course->id,
            'config' => json_encode([
                'theme' => 'sunset',
                'density' => 'small',
                'custom_css' => '.h5p-content { border: 1px solid red; }',
            ]),
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        // Warm cache.
        $before = util::get_resolved_config_for_course($course->id);
        $this->assertEquals('sunset', $before['theme']);
        $this->assertStringContainsString('border: 1px solid red', $before['custom_css']);

        // 1. Non-admin teacher resets inheritance: theme override is removed, custom_css is preserved.
        $this->setUser($teacher);
        util::reset_inheritance('course', $course->id);

        $afterteacher = util::get_resolved_config_for_course($course->id);
        $this->assertEquals('daylight', $afterteacher['theme']);
        $this->assertStringContainsString('border: 1px solid red', $afterteacher['custom_css']);

        // Non-admin should no longer see can_reset when only admin custom_css remains.
        $details = util::get_inheritance_details($course->id, null);
        $this->assertFalse($details['can_reset']);

        // 2. Admin resets inheritance: both theme override and custom_css are removed.
        $this->setAdminUser();
        $admindetails = util::get_inheritance_details($course->id, null);
        $this->assertTrue($admindetails['can_reset']);

        util::reset_inheritance('course', $course->id);
        $this->assertFalse($DB->record_exists('local_h5pthemer_course', ['courseid' => $course->id]));

        $afteradmin = util::get_resolved_config_for_course($course->id);
        $this->assertEquals('daylight', $afteradmin['theme']);
        $this->assertArrayNotHasKey('custom_css', $afteradmin);

        // 3. Non-admin resetting category inheritance also preserves category custom_css.
        $DB->insert_record('local_h5pthemer_category', [
            'categoryid' => $cat->id,
            'config' => json_encode([
                'theme' => 'mint',
                'custom_css' => '.h5p-content { padding: 4px; }',
            ]),
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        $this->setUser($teacher);
        util::reset_inheritance('category', $cat->id);

        $catrecord = $DB->get_record('local_h5pthemer_category', ['categoryid' => $cat->id]);
        $this->assertNotFalse($catrecord);
        $decodedcat = json_decode($catrecord->config, true);
        $this->assertArrayNotHasKey('theme', $decodedcat);
        $this->assertEquals('.h5p-content { padding: 4px; }', $decodedcat['custom_css']);
    }
}
