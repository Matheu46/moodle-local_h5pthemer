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
 * Plugin strings are defined here.
 *
 * @package     local_h5pthemer
 * @category    string
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['active_theme_source'] = 'Active Source';
$string['color_selector_alternative_button_aria'] = 'Pick alternative hue as contrast to main color';
$string['color_selector_alternative_label'] = 'Alternative';
$string['color_selector_background_button_aria'] = 'Pick color for the background';
$string['color_selector_background_label'] = 'Background';
$string['color_selector_buttons_button_aria'] = 'Pick main color, e.g. for buttons';
$string['color_selector_buttons_label'] = 'Buttons';
$string['color_selector_navigation_button_aria'] = 'Pick secondary color for navigation buttons';
$string['color_selector_navigation_label'] = 'Navigation';
$string['color_selector_title'] = 'Define theme colors';
$string['confirm_delete_preset'] = 'Are you sure you want to delete the theme "{$a}"?';
$string['confirm_reset_inheritance'] = 'Are you sure you want to remove local customizations and inherit styles from the parent level?';
$string['cumulative_css_rules'] = 'Cumulative CSS';
$string['custom_css'] = 'Custom CSS';
$string['custom_css_cumulative'] = 'Cumulative';
$string['custom_css_desc'] = 'Add custom CSS rules that will be injected into all H5P contents. This field is strictly reserved for administrators for security reasons.';
$string['custom_css_help'] = 'Add CSS rules that will be injected into H5P contents at this level. This CSS is cumulative, meaning it will be appended to any CSS inherited from parent categories and global settings.';
$string['custom_css_readonly'] = 'Read-only';
$string['delete'] = 'Delete';
$string['edit_level_settings'] = 'Edit settings for {$a}';
$string['effective_theme'] = 'Effective Theme';
$string['export'] = 'Export';
$string['has_custom_css_rules'] = 'Has custom CSS rules';
$string['importpreset'] = 'Import preset';
$string['importpreset_error'] = 'Invalid preset file format.';
$string['inherit_theme'] = 'Inherit theme from parent level';
$string['inherit_theme_desc'] = 'If enabled, the theme colors will be inherited from the parent category or global settings.';
$string['inheritance_card_desc'] = 'Understand how themes and custom CSS cascade from global and category levels to this context.';
$string['inheritance_card_title'] = 'Style Origin & Active Inheritance';
$string['inheritance_reset_success'] = 'Local customizations removed. Now inheriting styles from parent levels.';
$string['inherited'] = 'Inherited';
$string['invalid_presets_config'] = 'Invalid presets JSON configuration. Must be an array of objects with id, name, and colors.';
$string['invalid_theme_config'] = 'Invalid theme configuration. Please ensure you select a valid theme.';
$string['loading_scope'] = 'Themer loading scope';
$string['loading_scope_all'] = 'All content pages (includes embedded H5P in forums, pages, books, etc.)';
$string['loading_scope_desc'] = 'Choose where the H5P Themer script is loaded. Restricting it to dedicated H5P pages reduces browser and server overhead on sites that do not embed H5P inside other activities (such as forums or quizzes).';
$string['loading_scope_h5p_only'] = 'H5P activities only (mod_h5pactivity, mod_hvp, embed, Content bank)';
$string['no_custom_css_rules'] = 'No custom CSS';
$string['pluginname'] = 'H5P Themer';
$string['preset_name'] = 'Preset name';
$string['presets_json'] = 'Custom Presets';
$string['presets_json_desc'] = 'Stores saved custom presets.';
$string['preview_preview_label_prefix'] = 'Preview:';
$string['privacy:metadata'] = 'The H5P Themer plugin does not store any personal data.';
$string['reset_to_inherited'] = 'Reset to inherited theme';
$string['save_new_preset'] = 'Save as New Preset';
$string['saved_custom_themes'] = 'Saved Custom Themes';
$string['selector_density_label'] = 'Density';
$string['selector_density_value_large'] = 'Wide (default)';
$string['selector_density_value_medium'] = 'Medium';
$string['selector_density_value_small'] = 'Compact';
$string['selector_theme_label'] = 'Theme';
$string['selector_theme_value_custom'] = 'Custom Theme';
$string['selector_theme_value_dark'] = 'Dark';
$string['selector_theme_value_daylight'] = 'Daylight (default)';
$string['selector_theme_value_lavender'] = 'Lavender';
$string['selector_theme_value_mint'] = 'Mint';
$string['selector_theme_value_sunset'] = 'Sunset';
$string['settings'] = 'H5P Themer Settings';
$string['settings_site_global'] = 'Global Site Settings';
$string['themecolors'] = 'Theme Colors';
$string['themecolors_desc'] = 'Select the colors for your H5P content using the theme picker. The generated CSS variables will be applied to H5P elements.';
$string['this_level'] = 'This context';
$string['update_preset'] = 'Update preset';
