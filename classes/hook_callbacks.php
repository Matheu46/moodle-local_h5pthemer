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

use core\hook\output\before_footer_html_generation;

/**
 * Hook callbacks for local_h5pthemer.
 *
 * @package     local_h5pthemer
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Inject the H5P Themer AMD module before footer HTML generation.
     *
     * Handles injecting the theme into both core_h5p and mod_hvp iframes,
     * including embedded H5P pages that do not initialize navigation trees.
     *
     * @param before_footer_html_generation $hook
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        global $PAGE, $COURSE;

        if (during_initial_install()) {
            return;
        }

        if (!util::should_load_themer($PAGE)) {
            return;
        }

        $courseid = (!empty($PAGE->course->id))
            ? (int)$PAGE->course->id
            : ((!empty($COURSE->id)) ? (int)$COURSE->id : (int)SITEID);
        $cachekey = util::get_config_hash_for_course($courseid);
        $isloggedin = isloggedin();

        // Load the themer AMD module with a lightweight cache key for sessionStorage.
        $PAGE->requires->js_call_amd('local_h5pthemer/themer', 'init', [$courseid, $cachekey, $isloggedin]);
    }
}
