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

/**
 * Core logic for the H5P Themer plugin.
 *
 * @package     local_h5pthemer
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Extend navigation to inject our JS on every page.
 * Extend navigation to inject our JS on pages where H5P content may be present.
 * This handles injecting the theme into both core_h5p and mod_hvp iframes.
 *
 * @param navigation_node $navigation
 */
function local_h5pthemer_extend_navigation(navigation_node $navigation) {
    global $PAGE, $COURSE;

    if (!\local_h5pthemer\util::should_load_themer($PAGE)) {
        return;
    }

    $courseid = (!empty($COURSE->id)) ? (int)$COURSE->id : (int)SITEID;
    $cachekey = \local_h5pthemer\util::get_config_hash_for_course($courseid);
    $isloggedin = isloggedin();

    // We load the themer AMD module which will look for H5P iframes.
    // We pass a lightweight cache key to enable sessionStorage.
    $PAGE->requires->js_call_amd('local_h5pthemer/themer', 'init', [$courseid, $cachekey, $isloggedin]);
}

/**
 * Extends course navigation to add a settings link for teachers.
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context $context
 */
function local_h5pthemer_extend_navigation_course(navigation_node $navigation, $course, $context) {
    if (has_capability('moodle/course:update', $context)) {
        $url = new moodle_url('/local/h5pthemer/course_settings.php', ['id' => $course->id]);
        $node = navigation_node::create(
            get_string('pluginname', 'local_h5pthemer'),
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'local_h5pthemer_course_settings'
        );
        $navigation->add_node($node);
    }
}

/**
 * Extends category navigation to add a settings link for managers.
 *
 * @param navigation_node $navigation
 * @param context $context
 */
function local_h5pthemer_extend_navigation_category_settings(navigation_node $navigation, $context) {
    if ($context->contextlevel == CONTEXT_COURSECAT && has_capability('moodle/category:manage', $context)) {
        $url = new moodle_url('/local/h5pthemer/category_settings.php', ['id' => $context->instanceid]);
        $node = navigation_node::create(
            get_string('pluginname', 'local_h5pthemer'),
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'local_h5pthemer_category_settings'
        );
        $navigation->add_node($node);
    }
}
