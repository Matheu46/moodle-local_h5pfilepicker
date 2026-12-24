# Changelog

All notable changes to `local_h5pfilepicker` will be documented in this file.

## [v0.2.0] - 2026-12-24

### Added
- Support for the `mod_hvp` activity plugin editor on `/course/modedit.php` (both creating with `add=hvp` and editing with `update=<cmid>`), matching `iframe.h5p-editor-iframe` without requiring `mod_hvp` tables to be installed.
- PHPUnit coverage for `/course/modedit.php` (`add=hvp`, `update=<cmid>`) and `id` precedence over `plugin=h5p` on `/contentbank/edit.php`.

### Changed
- In `/contentbank/edit.php`, check the stored `contenttype` by `id` before checking the `plugin` query parameter, matching Moodle core behavior.
- Respect the current course upload size limit (`$PAGE->course->maxbytes`) when computing `maxbytes` for the File Picker display hint.
- Promoted maturity from `MATURITY_BETA` to `MATURITY_STABLE`.

## [v0.1.0] - 2026-12-08

### Added
- Initial release of **H5P Moodle File Picker** (`local_h5pfilepicker`).
- Hook callback on `\core\hook\output\before_footer_html_generation` targeting `/contentbank/edit.php` (H5P content) and `/h5p/edit.php`.
- AMD bridge (`local_h5pfilepicker/editor_bridge`) adding a **"Choose from Moodle"** button to H5P File, Image, Audio, and Video widgets inside the standard H5P editor iframe.
- Fetches selected files from Moodle's draft area (`draftfile.php`) and passes them directly to H5P's native upload flow.
- Admin setting (`local_h5pfilepicker/enabled`) to toggle the feature globally.
- Null privacy provider (`\local_h5pfilepicker\privacy\provider`).
- PHPUnit test suite (`tests/hook_callbacks_test.php` and `tests/privacy/provider_test.php`).
