# Changes Log

All notable changes to the **H5P Themer** (`local_h5pthemer`) plugin will be documented in this file.

## [v0.7.1] - 2026-12-29

### Fixed
- **Backup/Restore `custom_css`-Only Override Bug**: Updated `restore_local_h5pthemer_plugin::after_restore_course()` to call `util::clean_theme_config()` only when theme/density/color keys are present after extracting `custom_css`. Courses that inherit their theme and only define `custom_css` no longer receive a spurious `daylight` override on admin restore or a spurious record on non-admin restore.
- **Anonymous Visitor Support for Public Pages**: Updated `local_h5pthemer_get_config` (`loginrequired => false` in `db/services.php`) and `external\get_config::execute()` to allow non-logged-in visitors to fetch global theme settings when `$CFG->forcelogin` is disabled, while continuing to require login for all specific course IDs (preventing course enumeration). Updated `themer.js` to pass the login flag into `core/ajax`.

### Changed / Improved
- **Modern Hook API Migration (Moodle 4.5+)**: Migrated `themer` AMD module injection from the legacy `local_h5pthemer_extend_navigation()` callback to `\core\hook\output\before_footer_html_generation` (`db/hooks.php` and `classes/hook_callbacks.php`), ensuring page layout/type are fully initialized and covering pages without navigation trees (such as `/h5p/embed.php`).
- **Removed jQuery from `themer.js`**: Removed the `jquery` dependency from `amd/src/themer.js`, replacing `$(document).ready()` with `DOMContentLoaded` / `document.readyState` and `.done()`/`.fail()` with native `Promise` `.then()`/`.catch()`.

### Added
- **Expanded Test Coverage**: Added unit tests covering `custom_css`-only restore (`tests/backup_test.php`), anonymous/forcelogin/anti-enumeration external API behavior (`tests/external_test.php`), and `hook_callbacks` registration, embedded H5P pages, and login state forwarding (`tests/hook_callbacks_test.php`).

## [v0.7.0] - 2026-12-27

### Added
- **Configurable Loading Scope (`loading_scope`)**: Added a global admin setting allowing administrators to choose between loading the themer on all eligible content pages (`all`, default — supports embedded H5P in forums, pages, books, etc.) or restricting it to dedicated H5P pages only (`h5p_only` — `mod_h5pactivity`, `mod_hvp`, `h5p/embed.php`, and Content bank) to reduce browser and server overhead.
- **Unit Test Coverage**: Added `test_should_load_themer_h5p_only_scope()` in `tests/util_test.php` covering allowed and blocked page types across both `all` and `h5p_only` scopes.

### Changed / Performance
- **MutationObserver & Iframe Polling Optimization**: Refactored `amd/src/themer.js` to skip leaf nodes (`childElementCount > 0`), use `querySelector()` instead of `querySelectorAll().length > 0`, batch DOM mutation checks with `requestAnimationFrame`, query pending iframes via native `document.querySelectorAll`, skip already-completed iframes (`h5pThemerDone`), bind `load` listeners once per iframe, and clear failsafe `setTimeout` timers on completion.

### Fixed
- **DOM Hardening in Preset Actions**: Updated `amd/src/settings.js` so the Edit, Export, and Delete preset buttons set their labels via `.text()` instead of concatenating translation strings into raw HTML.
- **CI Release Workflow**: Updated tag reference checking and `camp-tools` version in `.github/workflows/camp-release.yml`.

## [v0.6.2] - 2026-12-26

### Fixed
- **Global Settings Cache Invalidation**: Replaced the non-existent `\core\event\config_updated` event observer with `\core\event\config_log_created` (checking `$event->other['plugin'] === 'local_h5pthemer'`) and registered `set_updatedcallback()` on `css_variables` and `custom_css` (`util::purge_all_resolved_config_cache()`). Changes to global theme or CSS settings now purge the `resolved_config` cache immediately without requiring a manual cache purge or course update.
- **Category Move Cache Invalidation**: Added an event observer for `\core\event\course_category_updated` so moving a subcategory to another parent invalidates the `resolved_config` cache and immediately reflects the new inheritance hierarchy.
- **Admin `custom_css` Protection on Reset**: Introduced `util::reset_inheritance()` for both course and category settings so resetting inheritance removes only local theme/density/color overrides and preserves admin-only `custom_css` when the user lacks `moodle/site:config`. Also updated `util::get_inheritance_details()` so `can_reset` is only enabled when a local theme override exists or an admin can clear local `custom_css`.

### Added
- **Composer Support**: Added `composer.json` (`matheu46/moodle-local_h5pthemer`, type `moodle-local`) with `composer/installers` configuration for installing the plugin via Composer.
- **Regression Tests**: Expanded `tests/util_test.php` with unit tests covering `purge_all_resolved_config_cache()`, cache invalidation via `\core\event\config_log_created`, moving a subcategory between parent categories, and `custom_css` protection during `reset_inheritance()`.

## [v0.6.1] - 2026-10-01

### Fixed
- **Backup and Restore Data Integrity**: Updated backup and restore routines to read from and write to the dedicated `{local_h5pthemer_course}` table instead of legacy `config_plugins`. Restored configurations are sanitized using `util::clean_theme_config()` and `custom_css` restoration is strictly restricted to users with `moodle/site:config` privileges.

### Changed / Performance
- **MUC Application Caching**: Implemented a dedicated Moodle Universal Cache (MUC) definition (`resolved_config`) to cache resolved course configurations. This eliminates the need to execute multiple database queries site-wide on every eligible page render, significantly improving scalability. Cache is automatically invalidated when course, category, or global plugin settings change.
- **Web Component Safe Initialization**: Refactored `amd/src/settings.js` to patch `getAttribute` exclusively on `PickerClass.prototype` rather than the global `HTMLElement.prototype`, preventing any prototype pollution or side-effects on native DOM elements.

## [v0.6.0] - 2026-09-30

### Added
- **Inheritance & Style Origin Panel**: Introduced a visual accordion in Course and Category settings displaying the full cascading tree (Global → Category → Course), highlighting the active theme source, cumulative CSS rules, and resolution hierarchy.
- **Direct Navigation to Parent Settings**: Added quick-access external links to edit parent configurations (Global Site Admin and Parent Categories) directly from the inheritance panel, securely guarded by capability checks (`moodle/site:config`, `moodle/category:manage`).
- **Explicit Theme Inheritance Switch**: Added a dedicated "Inherit theme from parent level" checkbox toggle that cleanly hides the color picker and defaults the theme choice, separating theme inheritance from custom CSS overrides.
- **Reset to Inherited Action**: Added a single-click "Reset to inherited theme" action that clears local overrides and aligns settings with the parent level.
- **Built-in Dark Theme Preset**: Added a high-contrast native "Dark" preset with modular management via a new AMD module (`amd/src/presets.js`).
- **Client-Side Caching & FOUC Prevention**: Implemented synchronous `sessionStorage` caching in `themer.js` with hash validation (`util::get_cache_hash`).
- **Automated Test Coverage**: Added PHPUnit unit tests covering form validation (`tests/form_test.php`), privacy provider subsystem (`tests/privacy/provider_test.php`), and inheritance tree resolution, overrides, and capability-based navigation permissions (`tests/util_test.php`).

### Changed / Improved
- **Bootstrap Cross-Version Compatibility (Moodle 4.5 to 5.3)**: Added scoped flexbox `gap` utility polyfills in `styles.css` (`.gap-1` through `.gap-5`) ensuring spacing consistency on Moodle 4.5 (Bootstrap 5.0.2) as well as Moodle 5.x (Bootstrap 5.3).
- **Dark Mode & CSS Modernization (Moodle 5.3)**: Refactored `styles.css` using modern Bootstrap CSS variables (`--bs-card-bg`, `--bs-border-color`, `--bs-tertiary-bg`, `[data-bs-theme="dark"]`) with robust legacy fallbacks.
- **Runtime Configuration Centralization**: Refactored `get_config` external API to delegate resolution to `util::get_runtime_config()` with internal request-level caching.

## [v0.5.1] - 2026-09-21

### Fixed
- **Course Theming Access**: Removed redundant `moodle/course:view` capability check in `get_config` external API, ensuring enrolled students and teachers can receive themed H5P content on course pages.
- **Preset Import Hardening (DOM XSS)**: Added color and variable name validation during preset JSON imports in `settings.js`, and switched to safe DOM creation with jQuery `.css()` for rendering color swatches.
- **Defense-in-Depth for CSS Injection**: Updated `themer.js` to inject custom stylesheets into H5P iframes via `textContent` instead of `innerHTML`.

## [0.5.0] - 2026-09-06

### Added
- **Custom CSS Support**: Added `custom_css` field across Global, Category, and Course levels. Custom CSS is accumulated and concatenated (Top-Down) allowing modular styling overrides.
- **Cascading Configuration**: Configurations on custom css is cascade automatically from Global -> Category -> Course. Themes override higher levels (most specific wins).
- **Category Level Settings**: Managers can now define specific H5P themes and CSS for entire categories of courses via a new navigation node.
- **Security for CSS Injection**: Enforced strict security on the `custom_css` field. It is rendered as `readonly` for standard users, only allowing users with `moodle/site:config` to save raw CSS.
- **Database Architecture**: Implemented `local_h5pthemer_category` and `local_h5pthemer_course` tables to store contextual settings natively, complete with `upgrade.php` routines.

### Changed / Refactored
- **UI & Layout Modernization**: Overhauled the administration and contextual settings pages using a card-based layout (Bootstrap) powered by Moodle's Mustache templates (`settings_layout.mustache`), removing legacy jQuery DOM generation.
- **Internationalization (i18n)**: Stripped all hardcoded English strings from JavaScript and migrated them to proper Moodle language strings (`local_h5pthemer.php`).
- **Comprehensive Testing**: Expanded PHPUnit test coverage (`external_test.php`, `lib_test.php`, `util_test.php`) testing hierarchical cascading, CSS accumulation, and capability-based navigation nodes.

## [0.4.0] - 2026-08-01

### Added
- **External API**: Introduced a new external API method `get_config` to retrieve H5P Themer configuration based on course ID.
- **Licensing**: Added Moodle licensing information to `settings.js` and `themer.js`.

### Changed / Refactored
- **Configuration Fetching**: Updated `themer.js` to use `core/ajax` for fetching configuration instead of `core/config`.

## [0.3.0] - 2026-07-31

### Added
- **Backup and Restore**: Added backup and restore plugin classes.

## [0.2.0] - 2026-07-23

### Added
- **AJAX Configuration Endpoint**: Introduced `ajax.php` to asynchronously serve course-level and site-level H5P theme settings.
- **Preset Editing**: Added ability to edit existing custom presets directly in the administration settings page.
- **Preset Import/Export**: Added functionality to export custom presets to JSON files and import preset configurations.
- **Preset Deletion & Management**: Enhanced custom preset deletion handling and management within the H5P Theme Picker UI.

### Changed / Refactored
- **Asynchronous Theme Fetching**: Updated `themer.js` AMD module to fetch theme configurations via AJAX based on course ID instead of inline script execution.
- **Modularized Settings Logic**: Refactored `settings.js` AMD module to modularize settings parsing, attribute assignment logic, and preset state management.

### Dependencies
- **H5P Theme Picker Update**: Updated third-party library `h5p-theme-picker` to version `0.0.13`.

## [0.1.0] - 2026-07-04

This is the initial release of the plugin, introducing dynamic theme coloring and styling capabilities for H5P content in Moodle.

### Added
- **Dynamic H5P Theme Picker Integration**: Bundled `h5p-theme-picker` (v0.0.10) as a third-party library (`thirdpartylibs.xml` & `readme_moodle.txt` compliant).
- **Global Theme Presets**: Administrators can choose from predefined presets (Daylight, Lavender, Mint, Sunset) or define a custom configuration.
- **Custom Preset Creator**: Interface to create, save, and delete custom CSS color variables directly within the plugin's administration page.
- **Course-level Override**: Teachers with course update capabilities can select specific H5P themes at the course level, overriding the site-wide settings.
- **Native Moodle Confirmations**: Replaced native browser popups with Moodle's `core/notification` confirmation dialogs for a consistent and accessible UI experience.
- **Privacy API Compliance**: Implemented `null_provider` (`classes/privacy/provider.php`) to explicitly state that the plugin does not store user-identifiable data.
