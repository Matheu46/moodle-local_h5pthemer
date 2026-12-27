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

/**
 * Utility class for local_h5pthemer.
 *
 * Handles validation and sanitization of JSON configurations, CSS variables, and color values.
 *
 * @package     local_h5pthemer
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class util {
    /** @var array Allowed density options. */
    public const ALLOWED_DENSITIES = ['large', 'medium', 'small'];

    /** @var string Load themer on all eligible content pages (default). */
    public const SCOPE_ALL = 'all';

    /** @var string Load themer only on dedicated H5P pages. */
    public const SCOPE_H5P_ONLY = 'h5p_only';

    /** @var array Standard CSS color names allowed. */
    public const ALLOWED_NAMED_COLORS = [
        'transparent', 'currentcolor', 'inherit', 'initial', 'unset',
        'black', 'silver', 'gray', 'white', 'maroon', 'red', 'purple', 'fuchsia',
        'green', 'lime', 'olive', 'yellow', 'navy', 'blue', 'teal', 'aqua',
        'orange', 'aliceblue', 'antiquewhite', 'aquamarine', 'azure', 'beige',
        'bisque', 'blanchedalmond', 'blueviolet', 'brown', 'burlywood', 'cadetblue',
        'chartreuse', 'chocolate', 'coral', 'cornflowerblue', 'cornsilk', 'crimson',
        'cyan', 'darkblue', 'darkcyan', 'darkgoldenrod', 'darkgray', 'darkgreen',
        'darkgrey', 'darkkhaki', 'darkmagenta', 'darkolivegreen', 'darkorange',
        'darkorchid', 'darkred', 'darksalmon', 'darkseagreen', 'darkslateblue',
        'darkslategray', 'darkslategrey', 'darkturquoise', 'darkviolet', 'deeppink',
        'deepskyblue', 'dimgray', 'dimgrey', 'dodgerblue', 'firebrick', 'floralwhite',
        'forestgreen', 'gainsboro', 'ghostwhite', 'gold', 'goldenrod', 'greenyellow',
        'grey', 'honeydew', 'hotpink', 'indianred', 'indigo', 'ivory', 'khaki',
        'lavender', 'lavenderblush', 'lawngreen', 'lemonchiffon', 'lightblue',
        'lightcoral', 'lightcyan', 'lightgoldenrodyellow', 'lightgray', 'lightgreen',
        'lightgrey', 'lightpink', 'lightsalmon', 'lightseagreen', 'lightskyblue',
        'lightslategray', 'lightslategrey', 'lightsteelblue', 'lightyellow', 'limegreen',
        'linen', 'magenta', 'mediumaquamarine', 'mediumblue', 'mediumorchid',
        'mediumpurple', 'mediumseagreen', 'mediumslateblue', 'mediumspringgreen',
        'mediumturquoise', 'mediumvioletred', 'midnightblue', 'mintcream', 'mistyrose',
        'moccasin', 'navajowhite', 'oldlace', 'olivedrab', 'orangered', 'orchid',
        'palegoldenrod', 'palegreen', 'paleturquoise', 'palevioletred', 'papayawhip',
        'peachpuff', 'peru', 'pink', 'plum', 'powderblue', 'rosybrown', 'royalblue',
        'saddlebrown', 'salmon', 'sandybrown', 'seagreen', 'seashell', 'sienna',
        'skyblue', 'slateblue', 'slategray', 'slategrey', 'snow', 'springgreen',
        'steelblue', 'tan', 'thistle', 'tomato', 'turquoise', 'violet', 'wheat',
        'whitesmoke', 'yellowgreen', 'rebeccapurple',
    ];

    /**
     * Validates and cleans a CSS value or color string.
     *
     * Supports Hex (#RGB, #RGBA, #RRGGBB, #RRGGBBAA), RGB(A), HSL(A), color-mix(),
     * var(--h5p-theme-*), numeric/dimensions (e.g. 0.6, 1rem), and standard named colors.
     * Rejects any string containing dangerous characters or unexpected CSS syntax.
     *
     * @param string $color Raw color or CSS value string.
     * @return string|null Cleaned value string or null if invalid.
     */
    public static function clean_css_color(string $color): ?string {
        $color = trim($color);

        if ($color === '') {
            return null;
        }

        // Block dangerous characters or attack keywords.
        if (preg_match('/[;{}<>"\x27\\\\]/', $color)) {
            return null;
        }
        if (preg_match('/(javascript|expression|url|@import|behavior|eval)/i', $color)) {
            return null;
        }

        // 1. Hex color check (#fff, #ffff, #ffffff, #ffffffff).
        if (preg_match('/^#([0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $color)) {
            return strtolower($color);
        }

        // 2. Numeric / percentage / dimensions (e.g. 0.6, 1rem, 16px, 100%).
        if (preg_match('/^-?\d+(?:\.\d+)?(?:px|rem|em|%|deg|turn|rad)?$/i', $color)) {
            return $color;
        }

        // 3. RGB / RGBA check.
        $rgbapattern = '/^rgba?\(\s*(?:(?:\d{1,3}(?:\.\d+)?%?|\.\d+%?)\s*[, ]\s*){2}'
            . '(?:\d{1,3}(?:\.\d+)?%?|\.\d+%?)'
            . '(?:\s*(?:,\s*|\/\s*)(?:0|1|0?\.\d+|\d{1,3}%))?\s*\)$/i';
        if (preg_match($rgbapattern, $color)) {
            return $color;
        }

        // 4. HSL / HSLA check.
        $hslpattern = '/^hsla?\(\s*(?:\d{1,3}(?:\.\d+)?(?:deg|rad|turn)?|\.\d+(?:deg|rad|turn)?)\s*[, ]\s*'
            . '\d{1,3}(?:\.\d+)?%\s*[, ]\s*\d{1,3}(?:\.\d+)?%'
            . '(?:\s*(?:,\s*|\/\s*)(?:0|1|0?\.\d+|\d{1,3}%))?\s*\)$/i';
        if (preg_match($hslpattern, $color)) {
            return $color;
        }

        // 5. CSS variable references.
        if (preg_match('/^var\(\s*--h5p-theme-[a-z0-9-]+\s*\)$/i', $color)) {
            return $color;
        }

        // 6. CSS color-mix expressions.
        if (preg_match('/^color-mix\(\s*in\s+[a-z0-9-]+\s*,\s*[^,;{}]+\s*,\s*[^,;{}]+\s*\)$/i', $color)) {
            return $color;
        }

        // 7. Named colors check.
        $lowered = strtolower($color);
        if (in_array($lowered, self::ALLOWED_NAMED_COLORS, true)) {
            return $lowered;
        }

        return null;
    }

    /**
     * Checks whether a CSS variable name is valid and allowed for H5P Themer.
     *
     * @param string $name CSS variable name (e.g. '--h5p-theme-main-cta-base').
     * @return bool True if valid.
     */
    public static function is_valid_css_variable_name(string $name): bool {
        return (bool)preg_match('/^--h5p-theme-[a-z0-9-]+$/', $name) && strlen($name) <= 64;
    }

    /**
     * Validates a theme JSON configuration string.
     *
     * @param string $json Raw JSON string.
     * @return bool True if valid and safe, false otherwise.
     */
    public static function validate_theme_json(string $json): bool {
        $json = trim($json);
        if ($json === '') {
            return true;
        }

        $data = json_decode($json, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            return false;
        }

        if (isset($data['theme'])) {
            if (!is_string($data['theme']) || !preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $data['theme'])) {
                return false;
            }
        }

        if (isset($data['density'])) {
            $isvaliddensity = in_array($data['density'], self::ALLOWED_DENSITIES, true) || $data['density'] === '';
            if (!is_string($data['density']) || !$isvaliddensity) {
                return false;
            }
        }

        if (isset($data['colors'])) {
            if (!is_array($data['colors'])) {
                return false;
            }
            foreach ($data['colors'] as $key => $value) {
                if (!is_string($key) || !self::is_valid_css_variable_name($key)) {
                    return false;
                }
                if (!is_string($value) || self::clean_css_color($value) === null) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Cleans and normalizes a theme JSON configuration string.
     *
     * @param string $json Raw JSON string.
     * @return string Sanitized JSON string.
     */
    public static function clean_theme_config(string $json): string {
        $json = trim($json);
        if ($json === '') {
            return '';
        }

        $data = json_decode($json, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            return json_encode([
                'theme' => 'daylight',
                'density' => 'large',
                'colors' => (object)[],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        $clean = [];

        // Clean theme name.
        if (
            !empty($data['theme']) && is_string($data['theme']) &&
            preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $data['theme'])
        ) {
            $clean['theme'] = $data['theme'];
        } else {
            $clean['theme'] = 'daylight';
        }

        // Clean density.
        if (
            !empty($data['density']) && is_string($data['density']) &&
            in_array($data['density'], self::ALLOWED_DENSITIES, true)
        ) {
            $clean['density'] = $data['density'];
        } else {
            $clean['density'] = 'large';
        }

        // Clean colors.
        $cleancolors = [];
        if (!empty($data['colors']) && is_array($data['colors'])) {
            foreach ($data['colors'] as $key => $value) {
                if (is_string($key) && self::is_valid_css_variable_name($key)) {
                    $cleanedcolor = is_string($value) ? self::clean_css_color($value) : null;
                    if ($cleanedcolor !== null) {
                        $cleancolors[$key] = $cleanedcolor;
                    }
                }
            }
        }
        $clean['colors'] = empty($cleancolors) ? (object)[] : $cleancolors;

        return json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Validates a presets JSON configuration string.
     *
     * @param string $json Raw JSON string representing array of presets.
     * @return bool True if valid, false otherwise.
     */
    public static function validate_presets_json(string $json): bool {
        $json = trim($json);
        if ($json === '') {
            return true;
        }

        $data = json_decode($json, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            return false;
        }

        foreach ($data as $preset) {
            if (!is_array($preset)) {
                return false;
            }
            if (
                empty($preset['id']) || !is_string($preset['id']) ||
                !preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $preset['id'])
            ) {
                return false;
            }
            if (isset($preset['colors'])) {
                if (!is_array($preset['colors'])) {
                    return false;
                }
                foreach ($preset['colors'] as $key => $value) {
                    if (!is_string($key) || !self::is_valid_css_variable_name($key)) {
                        return false;
                    }
                    if (!is_string($value) || self::clean_css_color($value) === null) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Cleans and normalizes a presets JSON configuration string.
     *
     * @param string $json Raw JSON string.
     * @return string Sanitized JSON string.
     */
    public static function clean_presets_config(string $json): string {
        $json = trim($json);
        if ($json === '') {
            return '';
        }

        $data = json_decode($json, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            return '[]';
        }

        $cleanpresets = [];
        foreach ($data as $preset) {
            if (!is_array($preset) || empty($preset['id']) || !is_string($preset['id'])) {
                continue;
            }

            $id = $preset['id'];
            if (!preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $id)) {
                continue;
            }

            $name = $id;
            if (!empty($preset['name']) && is_string($preset['name'])) {
                $name = clean_param($preset['name'], PARAM_TEXT);
            }

            $cleancolors = [];
            if (!empty($preset['colors']) && is_array($preset['colors'])) {
                foreach ($preset['colors'] as $key => $value) {
                    if (is_string($key) && self::is_valid_css_variable_name($key)) {
                        $cleanedcolor = is_string($value) ? self::clean_css_color($value) : null;
                        if ($cleanedcolor !== null) {
                            $cleancolors[$key] = $cleanedcolor;
                        }
                    }
                }
            }

            $cleanpresets[] = [
                'id' => $id,
                'name' => $name,
                'colors' => empty($cleancolors) ? (object)[] : $cleancolors,
            ];
        }

        return json_encode($cleanpresets, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Determines whether the themer AMD module should be loaded on the given page.
     *
     * Prevents unnecessary JS execution and MutationObservers on administrative,
     * authentication, and maintenance pages where H5P content is never present.
     *
     * @param \moodle_page $page The current page object.
     * @return bool True if the themer module should be loaded, false otherwise.
     */
    public static function should_load_themer(\moodle_page $page): bool {
        // Do not load in CLI, AJAX, or WebService contexts (except during PHPUnit tests).
        if (defined('CLI_SCRIPT') && CLI_SCRIPT && (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST)) {
            return false;
        }
        if (defined('AJAX_SCRIPT') && AJAX_SCRIPT) {
            return false;
        }
        if (defined('WS_SERVER') && WS_SERVER) {
            return false;
        }

        // Check page layout. Layouts that never contain H5P content are excluded.
        $excludedlayouts = [
            'admin',
            'login',
            'maintenance',
            'redirect',
            'print',
        ];
        if (in_array($page->pagelayout, $excludedlayouts, true)) {
            return false;
        }

        // Check pagetype. Generating/checking the full URL can trigger heavy initializations.
        $pagetype = $page->pagetype;

        // If restricted to dedicated H5P pages, only load on matching page types.
        $scope = get_config('local_h5pthemer', 'loading_scope');
        if ($scope === self::SCOPE_H5P_ONLY) {
            if (empty($pagetype)) {
                return false;
            }
            $allowedprefixes = [
                'mod-h5pactivity-',
                'mod-hvp-',
                'h5p-embed',
                'contentbank-',
            ];
            foreach ($allowedprefixes as $prefix) {
                if (strpos($pagetype, $prefix) === 0) {
                    return true;
                }
            }
            return false;
        }

        if (!empty($pagetype)) {
            $excludedprefixes = [
                'admin-',
                'login-',
                'user-',
                'grade-',
                'report-',
                'calendar-',
                'message-',
                'badges-',
                'local-h5pthemer-',
            ];
            foreach ($excludedprefixes as $prefix) {
                if (strpos($pagetype, $prefix) === 0) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Purges or invalidates the resolved config cache.
     *
     * @param int|null $courseid Course ID to invalidate, or null to purge all.
     * @return void
     */
    public static function purge_resolved_config_cache(?int $courseid = null): void {
        try {
            $cache = \cache::make('local_h5pthemer', 'resolved_config');
            if ($courseid !== null) {
                $cache->delete((string)$courseid);
            } else {
                $cache->purge();
            }
        } catch (\Throwable $e) {
            // Failsafe if cache store is unavailable or uninitialised during upgrade/install.
            return;
        }
    }

    /**
     * Callback-safe wrapper to purge the entire resolved config cache.
     *
     * Intended for use with admin_setting::set_updatedcallback(), which passes
     * the setting's full name string as the first argument.
     *
     * @return void
     */
    public static function purge_all_resolved_config_cache(): void {
        self::purge_resolved_config_cache();
    }

    /**
     * Retrieves the resolved configuration for a specific course context.
     * Merges global, category, and course configurations top-down.
     *
     * @param int $courseid
     * @return array The resolved configuration array
     */
    public static function get_resolved_config_for_course($courseid) {
        global $SITE, $DB;

        try {
            $cache = \cache::make('local_h5pthemer', 'resolved_config');
            $cachedconfig = $cache->get((string)$courseid);
            if ($cachedconfig !== false) {
                return $cachedconfig;
            }
        } catch (\Throwable $e) {
            $cache = null;
        }

        $finalconfig = [];
        $accumulatedcss = '';

        // 1. Global config
        $jsonconfig = get_config('local_h5pthemer', 'css_variables');
        if ($jsonconfig) {
            $parsed = json_decode($jsonconfig, true);
            if (is_array($parsed)) {
                $finalconfig = $parsed;
            }
        }
        $globalcss = get_config('local_h5pthemer', 'custom_css');
        if (!empty($globalcss)) {
            $accumulatedcss .= $globalcss . "\n";
        }

        if ($courseid && $courseid != $SITE->id) {
            // 2. Categories (Top-Down: from root to closest)
            $sql = "SELECT cc.path
                      FROM {course} c
                      JOIN {course_categories} cc ON cc.id = c.category
                     WHERE c.id = :courseid";
            $path = $DB->get_field_sql($sql, ['courseid' => $courseid]);

            if ($path) {
                $categoryids = explode('/', trim($path, '/'));

                if (!empty($categoryids)) {
                    [$insql, $inparams] = $DB->get_in_or_equal($categoryids);
                    $catconfigs = $DB->get_records_select(
                        'local_h5pthemer_category',
                        "categoryid $insql",
                        $inparams,
                        '',
                        'categoryid, config'
                    );

                    foreach ($categoryids as $catid) {
                        if (isset($catconfigs[$catid]) && !empty($catconfigs[$catid]->config)) {
                            $catconfig = json_decode($catconfigs[$catid]->config, true);
                            if (is_array($catconfig)) {
                                if (!empty($catconfig['theme']) && $catconfig['theme'] !== 'default') {
                                    $themeconfig = $catconfig;
                                    unset($themeconfig['custom_css']);
                                    $finalconfig = array_merge($finalconfig, $themeconfig);
                                }
                                if (!empty($catconfig['custom_css'])) {
                                    $accumulatedcss .= $catconfig['custom_css'] . "\n";
                                }
                            }
                        }
                    }
                }
            }

            // 3. Course config
            $record = $DB->get_record('local_h5pthemer_course', ['courseid' => $courseid], 'config');
            if ($record && !empty($record->config)) {
                $courseconfig = json_decode($record->config, true);
                if (is_array($courseconfig)) {
                    if (!empty($courseconfig['theme']) && $courseconfig['theme'] !== 'default') {
                        $themeconfig = $courseconfig;
                        unset($themeconfig['custom_css']);
                        $finalconfig = array_merge($finalconfig, $themeconfig);
                    }
                    if (!empty($courseconfig['custom_css'])) {
                        $accumulatedcss .= $courseconfig['custom_css'] . "\n";
                    }
                }
            }
        }

        if (!empty($accumulatedcss)) {
            $finalconfig['custom_css'] = trim($accumulatedcss);
        }

        if (isset($cache)) {
            $cache->set((string)$courseid, $finalconfig);
        }

        return $finalconfig;
    }

    /**
     * Resets local theme overrides for a course or category while preserving
     * admin-only custom CSS if the current user lacks site config capability.
     *
     * @param string $scope Either 'course' or 'category'.
     * @param int $instanceid Course ID or Category ID.
     * @return void
     */
    public static function reset_inheritance(string $scope, int $instanceid): void {
        global $DB;

        if ($scope === 'course') {
            $table = 'local_h5pthemer_course';
            $keyfield = 'courseid';
            $purgecourseid = $instanceid;
        } else if ($scope === 'category') {
            $table = 'local_h5pthemer_category';
            $keyfield = 'categoryid';
            $purgecourseid = null;
        } else {
            throw new \coding_exception('Invalid reset scope: ' . $scope);
        }

        $isadmin = has_capability('moodle/site:config', \context_system::instance());
        $existing = $DB->get_record($table, [$keyfield => $instanceid]);

        if ($existing) {
            $preservedcss = null;
            if (!$isadmin && !empty($existing->config)) {
                $oldconfig = json_decode($existing->config, true);
                if (is_array($oldconfig) && isset($oldconfig['custom_css']) && $oldconfig['custom_css'] !== '') {
                    $preservedcss = $oldconfig['custom_css'];
                }
            }

            if ($preservedcss !== null) {
                $existing->config = json_encode(['custom_css' => $preservedcss]);
                $existing->timemodified = time();
                $DB->update_record($table, $existing);
            } else {
                $DB->delete_records($table, [$keyfield => $instanceid]);
            }
        }

        self::purge_resolved_config_cache($purgecourseid);
    }

    /**
     * Generates a lightweight hash for the active configuration.
     * This is used as a cache key by the frontend to know if settings have changed.
     *
     * @param int $courseid
     * @return string A short hash (e.g. crc32) representing the current config
     */
    public static function get_config_hash_for_course($courseid) {
        $config = self::get_resolved_config_for_course($courseid);
        return hash('crc32', json_encode($config));
    }

    /**
     * Calculates the inheritance tree and active styles for a given context.
     *
     * @param int|null $courseid Course ID (if in course context)
     * @param int|null $categoryid Category ID (if in category context)
     * @return array Array containing the inheritance resolution and levels tree.
     */
    public static function get_inheritance_details(?int $courseid = null, ?int $categoryid = null): array {
        global $SITE, $DB;

        $levels = [];
        $totalcsssources = 0;
        $activethemesource = '';
        $effectivetheme = 'daylight';
        $haslocaloverride = false;

        $presetsjson = get_config('local_h5pthemer', 'presets_json');
        $presets = $presetsjson ? json_decode($presetsjson, true) : [];
        if (!is_array($presets)) {
            $presets = [];
        }

        $getthemelabel = function ($theme) use ($presets) {
            if (empty($theme) || $theme === 'default') {
                return get_string('inherited', 'local_h5pthemer');
            }
            if ($theme === 'custom') {
                return get_string('selector_theme_value_custom', 'local_h5pthemer');
            }
            $standard = [
                'daylight' => get_string('selector_theme_value_daylight', 'local_h5pthemer'),
                'dark' => get_string('selector_theme_value_dark', 'local_h5pthemer'),
                'lavender' => get_string('selector_theme_value_lavender', 'local_h5pthemer'),
                'mint' => get_string('selector_theme_value_mint', 'local_h5pthemer'),
                'sunset' => get_string('selector_theme_value_sunset', 'local_h5pthemer'),
            ];
            if (isset($standard[$theme])) {
                return $standard[$theme];
            }
            foreach ($presets as $preset) {
                if ($preset['id'] === $theme) {
                    return $preset['name'] ?? $theme;
                }
            }
            return ucfirst($theme);
        };

        // 1. Global / Site level
        $globalconfigjson = get_config('local_h5pthemer', 'css_variables');
        $globaltheme = 'daylight';
        if ($globalconfigjson) {
            $parsed = json_decode($globalconfigjson, true);
            if (is_array($parsed) && !empty($parsed['theme'])) {
                $globaltheme = $parsed['theme'];
            }
        }
        $globalcss = get_config('local_h5pthemer', 'custom_css');
        $hasglobalcss = !empty(trim($globalcss));
        if ($hasglobalcss) {
            $totalcsssources++;
        }

        $activethemesource = get_string('settings_site_global', 'local_h5pthemer') ?: 'Site Global';
        $effectivetheme = $globaltheme;

        $syscontext = \context_system::instance();
        $iscurrentsite = ($courseid === null && $categoryid === null);
        $globalediturl = null;
        if (has_capability('moodle/site:config', $syscontext) && !$iscurrentsite) {
            $globalediturl = (new \moodle_url('/admin/settings.php', ['section' => 'local_h5pthemer']))->out(false);
        }

        $levels[] = [
            'levelid' => 0,
            'type' => 'site',
            'type_label' => 'Global',
            'name' => $activethemesource,
            'theme' => $globaltheme,
            'theme_display' => $getthemelabel($globaltheme),
            'has_custom_css' => $hasglobalcss,
            'is_current' => $iscurrentsite,
            'is_active_source' => false, // Will be set later.
            'edit_url' => $globalediturl,
        ];

        // 2. Categories.
        $targetcatid = null;
        if ($courseid && $courseid != $SITE->id) {
            $targetcatid = $DB->get_field('course', 'category', ['id' => $courseid]);
        } else if ($categoryid) {
            $targetcatid = $categoryid;
        }

        if ($targetcatid) {
            $path = $DB->get_field('course_categories', 'path', ['id' => $targetcatid]);
            if ($path) {
                $categoryids = explode('/', trim($path, '/'));
                if (!empty($categoryids)) {
                    [$insql, $inparams] = $DB->get_in_or_equal($categoryids);
                    $catrecords = $DB->get_records_select(
                        'course_categories',
                        "id $insql",
                        $inparams,
                        'depth ASC',
                        'id, name, depth'
                    );

                    $catconfigs = $DB->get_records_select(
                        'local_h5pthemer_category',
                        "categoryid $insql",
                        $inparams,
                        '',
                        'categoryid, config'
                    );

                    foreach ($categoryids as $catid) {
                        if (!isset($catrecords[$catid])) {
                            continue;
                        }
                        $catcontext = \context_coursecat::instance($catid);
                        $catname = format_string($catrecords[$catid]->name, true, ['context' => $catcontext]);
                        $cattheme = 'default';
                        $hascatcss = false;
                        $iscurrent = ($categoryid == $catid && $courseid === null);

                        if (isset($catconfigs[$catid]) && !empty($catconfigs[$catid]->config)) {
                            $catconfig = json_decode($catconfigs[$catid]->config, true);
                            if (is_array($catconfig)) {
                                if (!empty($catconfig['theme']) && $catconfig['theme'] !== 'default') {
                                    $cattheme = $catconfig['theme'];
                                    $effectivetheme = $cattheme;
                                    $activethemesource = $catname;
                                    if ($iscurrent) {
                                        $haslocaloverride = true;
                                    }
                                }
                                if (!empty($catconfig['custom_css'])) {
                                    $hascatcss = true;
                                    $totalcsssources++;
                                }
                            }
                        }

                        $caneditcat = has_capability('moodle/category:manage', $catcontext);
                        $catediturl = null;
                        if ($caneditcat && !$iscurrent) {
                            $catediturl = (new \moodle_url('/local/h5pthemer/category_settings.php', ['id' => $catid]))->out(false);
                        }

                        $levels[] = [
                            'levelid' => $catid,
                            'type' => 'category',
                            'type_label' => get_string('category'),
                            'name' => $catname,
                            'theme' => $cattheme,
                            'theme_display' => $getthemelabel($cattheme),
                            'has_custom_css' => $hascatcss,
                            'is_current' => $iscurrent,
                            'is_active_source' => false,
                            'edit_url' => $catediturl,
                        ];
                    }
                }
            }
        }

        // 3. Course
        if ($courseid && $courseid != $SITE->id) {
            $coursecontext = \context_course::instance($courseid);
            $rawcoursename = $DB->get_field('course', 'fullname', ['id' => $courseid]);
            $coursename = format_string($rawcoursename, true, ['context' => $coursecontext]);
            $coursetheme = 'default';
            $hascoursecss = false;
            $iscurrent = true;

            $record = $DB->get_record('local_h5pthemer_course', ['courseid' => $courseid], 'config');
            if ($record && !empty($record->config)) {
                $courseconfig = json_decode($record->config, true);
                if (is_array($courseconfig)) {
                    if (!empty($courseconfig['theme']) && $courseconfig['theme'] !== 'default') {
                        $coursetheme = $courseconfig['theme'];
                        $effectivetheme = $coursetheme;
                        $activethemesource = $coursename;
                        $haslocaloverride = true;
                    }
                    if (!empty($courseconfig['custom_css'])) {
                        $hascoursecss = true;
                        $totalcsssources++;
                    }
                }
            }

            $caneditcourse = has_capability('moodle/course:update', $coursecontext);
            $courseediturl = null;
            if ($caneditcourse && !$iscurrent) {
                $courseediturl = (new \moodle_url('/local/h5pthemer/course_settings.php', ['id' => $courseid]))->out(false);
            }

            $levels[] = [
                'levelid' => $courseid,
                'type' => 'course',
                'type_label' => get_string('course'),
                'name' => $coursename,
                'theme' => $coursetheme,
                'theme_display' => $getthemelabel($coursetheme),
                'has_custom_css' => $hascoursecss,
                'is_current' => $iscurrent,
                'is_active_source' => false,
                'edit_url' => $courseediturl,
            ];
        }

        // Mark the active source.
        $foundactive = false;
        for ($i = count($levels) - 1; $i >= 0; $i--) {
            if ($levels[$i]['theme'] !== 'default' && !$foundactive) {
                $levels[$i]['is_active_source'] = true;
                $foundactive = true;
            }
        }

        // If nothing was overridden, global is the active source.
        if (!$foundactive && !empty($levels)) {
            $levels[0]['is_active_source'] = true;
        }

        // Generate the reset URL.
        $reseturl = null;
        $lastindex = count($levels) - 1;
        $haslastcss = !empty($levels) && !empty($levels[$lastindex]['has_custom_css']);
        $isadmin = has_capability('moodle/site:config', $syscontext);
        if ($haslocaloverride || ($isadmin && $haslastcss && ($courseid || $categoryid))) {
            if ($courseid) {
                $reseturl = new \moodle_url('/local/h5pthemer/course_settings.php', [
                    'id' => $courseid,
                    'reset_inheritance' => 1,
                    'sesskey' => sesskey(),
                ]);
            } else if ($categoryid) {
                $reseturl = new \moodle_url('/local/h5pthemer/category_settings.php', [
                    'id' => $categoryid,
                    'reset_inheritance' => 1,
                    'sesskey' => sesskey(),
                ]);
            }
        }

        return [
            'has_inheritance' => count($levels) > 1,
            'effective_theme' => $effectivetheme,
            'effective_theme_label' => $getthemelabel($effectivetheme),
            'effective_theme_source' => $activethemesource,
            'total_css_sources' => $totalcsssources,
            'has_local_override' => $haslocaloverride,
            'levels' => $levels,
            'can_reset' => !empty($reseturl),
            'reset_url' => $reseturl ? $reseturl->out(false) : null,
        ];
    }
}
