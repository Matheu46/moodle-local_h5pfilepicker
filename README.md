# local_h5pfilepicker

Moodle local plugin that adds a **"Choose from Moodle"** button inside the standard H5P editor (`contentbank/edit.php` and `h5p/edit.php`) and the `mod_hvp` activity editor (`course/modedit.php`), allowing authors to pick files from Moodle repositories (Private files, Recent files, Google Drive, etc.) directly in H5P file, image, audio, and video fields.

## How it works

1. Registers a callback for `\core\hook\output\before_footer_html_generation` in `db/hooks.php`.
2. On H5P and `mod_hvp` editor pages, initializes Moodle File Picker configurations (`image`, `audio`, `video`, `file`) with `FILE_INTERNAL` return type and passes them to the AMD module `local_h5pfilepicker/editor_bridge`.
3. Inside the same-origin H5P editor `<iframe>`, patches `H5PEditor.File.prototype.addFile`, `H5PEditor.widgets.image.prototype.addFile`, and `H5PEditor.AV.prototype.appendTo` to render a "Choose from Moodle" button alongside the default upload controls.
4. When the user selects a file in Moodle's File Picker, the bridge fetches the file from the draft area (`draftfile.php`) as a `Blob` and passes it to `widget.upload(blob, filename)` so H5P handles progress, upload, preview, and packaging natively.

## Requirements

- Moodle 4.4 or later (`core\hook\output\before_footer_html_generation`).

## Settings

- **Site administration → Plugins → Local plugins → H5P Moodle File Picker**: enable or disable the button globally.
