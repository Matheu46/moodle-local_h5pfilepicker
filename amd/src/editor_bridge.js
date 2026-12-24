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

/**
 * Bridge between Moodle File Picker and the standard H5P editor iframe.
 *
 * @module     local_h5pfilepicker/editor_bridge
 * @copyright  2026 Matheus Mathias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';
import Notification from 'core/notification';

const CONFIG_ELEMENT_ID = 'local-h5pfilepicker-config';
const STYLE_ELEMENT_ID = 'local-h5pfilepicker-styles';
const IFRAME_SELECTOR = 'iframe[name="h5p-editor"], iframe.h5p-editor-iframe, .h5p-editor iframe';

/** @type {Object|null} */
let filePickerConfig = null;

/**
 * Open the Moodle File Picker modal and resolve with the chosen file metadata.
 *
 * @param {string} fieldType Field type ('image', 'audio', 'video', or 'file').
 * @returns {Promise<Object>} Selected file object returned by M.core_filepicker.
 */
const openMoodleFilePicker = (fieldType) => new Promise((resolve, reject) => {
    const baseConfig = filePickerConfig[fieldType] || filePickerConfig.file;
    if (!baseConfig) {
        reject(new Error(`Missing filepicker configuration for type "${fieldType}".`));
        return;
    }

    const options = {
        ...baseConfig,
        formcallback: (data) => resolve(data),
        previousActiveElement: document.activeElement,
    };

    Y.use('core_filepicker', () => {
        M.core_filepicker.show(Y, options);
    });
});

/**
 * Extract a fallback filename from a draftfile URL.
 *
 * @param {string} url The draftfile URL.
 * @returns {string} Extracted filename.
 */
const extractFilenameFromUrl = (url) => {
    try {
        const parsed = new URL(url, window.location.origin);
        const parts = parsed.pathname.split('/');
        const last = parts[parts.length - 1];
        return last ? decodeURIComponent(last) : 'file';
    } catch (e) {
        return 'file';
    }
};

/**
 * Open Moodle File Picker, fetch the selected draft file as a Blob, and pass it to the H5P widget.
 *
 * @param {Object} widget H5P File/Image/AV widget instance.
 * @param {string} fieldType Field type ('image', 'audio', 'video', or 'file').
 * @param {boolean} isImage Whether the widget is an H5P image widget.
 * @param {Object} strings Localized UI strings.
 * @returns {Promise<void>}
 */
const selectAndUpload = async(widget, fieldType, isImage, strings) => {
    try {
        const selected = await openMoodleFilePicker(fieldType);
        if (!selected || !selected.url) {
            return;
        }

        const response = await fetch(selected.url, {credentials: 'same-origin'});
        if (!response.ok) {
            throw new Error(strings.fetcherror);
        }

        const blob = await response.blob();
        const filename = selected.file || extractFilenameFromUrl(selected.url);

        if (isImage) {
            widget.isOriginalImage = true;
        }

        widget.upload(blob, filename);
    } catch (error) {
        Notification.exception(error);
    }
};

/**
 * Inject minimal styles for the "Choose from Moodle" button inside the H5P iframe.
 *
 * @param {Document} doc Iframe document.
 */
const injectIframeStyles = (doc) => {
    if (!doc || !doc.head || doc.getElementById(STYLE_ELEMENT_ID)) {
        return;
    }

    const style = doc.createElement('style');
    style.id = STYLE_ELEMENT_ID;
    style.textContent = `
        .local-h5pfilepicker-wrap {
            margin-top: 6px;
        }
        .local-h5pfilepicker-wrap-av {
            margin-top: 10px;
            text-align: center;
        }
        .local-h5pfilepicker-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.4;
            color: #1d2125;
            background-color: #f8f9fa;
            border: 1px solid #ced4da;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .local-h5pfilepicker-btn:hover,
        .local-h5pfilepicker-btn:focus {
            background-color: #e9ecef;
            border-color: #adb5bd;
            outline: none;
        }
        .local-h5pfilepicker-btn svg {
            width: 14px;
            height: 14px;
            flex-shrink: 0;
            fill: currentColor;
        }
    `;
    doc.head.appendChild(style);
};

/**
 * Create a "Choose from Moodle" button inside the iframe document.
 *
 * @param {Document} doc Iframe document.
 * @param {Object} strings Localized strings.
 * @param {Function} onClick Click handler.
 * @returns {HTMLButtonElement} Button element.
 */
const createPickerButton = (doc, strings, onClick) => {
    const button = doc.createElement('button');
    button.type = 'button';
    button.className = 'local-h5pfilepicker-btn';
    button.title = strings.choosefrommoodletitle;
    button.innerHTML =
        '<svg viewBox="0 0 16 16" aria-hidden="true">' +
        '<path d="M1.5 2A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h13' +
        'a1.5 1.5 0 0 0 1.5-1.5V5.5A1.5 1.5 0 0 0 14.5 4H7.707' +
        'l-1.353-1.354A1.5 1.5 0 0 0 5.293 2H1.5z"/>' +
        '</svg>';

    const label = doc.createElement('span');
    label.textContent = strings.choosefrommoodle;
    button.appendChild(label);

    button.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        onClick();
    });

    return button;
};

/**
 * Attach a Moodle File Picker button to an H5P File or Image widget.
 *
 * @param {Object} widget H5P File/Image widget instance.
 * @param {boolean} isImage Whether this is an image widget.
 * @param {Object} strings Localized strings.
 */
const attachFileWidgetButton = (widget, isImage, strings) => {
    const fileEl = widget.$file && widget.$file[0];
    if (!fileEl) {
        return;
    }

    const doc = fileEl.ownerDocument;
    if (!doc) {
        return;
    }

    const existing = fileEl.querySelector('.local-h5pfilepicker-wrap');
    if (existing) {
        existing.remove();
    }

    const fieldType = (widget.field && widget.field.type) ? widget.field.type : 'file';
    const wrap = doc.createElement('div');
    wrap.className = 'local-h5pfilepicker-wrap';
    wrap.appendChild(createPickerButton(doc, strings, () => {
        selectAndUpload(widget, fieldType, isImage, strings);
    }));

    fileEl.appendChild(wrap);
};

/**
 * Attach a Moodle File Picker button to an H5P Audio/Video widget dialog.
 *
 * @param {Object} widget H5P AV widget instance.
 * @param {Object} strings Localized strings.
 */
const attachAvWidgetButton = (widget, strings) => {
    const dialogEl = widget.$addDialog && widget.$addDialog[0];
    if (!dialogEl) {
        return;
    }

    const dropzone = dialogEl.querySelector('.h5p-file-drop-upload');
    if (!dropzone || dialogEl.querySelector('.local-h5pfilepicker-wrap-av')) {
        return;
    }

    const doc = dialogEl.ownerDocument;
    const fieldType = (widget.field && widget.field.type) ? widget.field.type : 'file';

    const wrap = doc.createElement('div');
    wrap.className = 'local-h5pfilepicker-wrap local-h5pfilepicker-wrap-av';
    wrap.appendChild(createPickerButton(doc, strings, () => {
        selectAndUpload(widget, fieldType, false, strings);
    }));

    dropzone.insertAdjacentElement('afterend', wrap);
};

/**
 * Patch H5PEditor widgets inside the given iframe window.
 *
 * @param {Window} iframeWindow Iframe contentWindow.
 * @param {Object} strings Localized strings.
 * @returns {boolean} True if patched (or already patched).
 */
const patchH5PEditor = (iframeWindow, strings) => {
    if (!iframeWindow || !iframeWindow.H5PEditor) {
        return false;
    }

    const H5PEditor = iframeWindow.H5PEditor;
    if (H5PEditor._localH5pFilePickerPatched) {
        return true;
    }

    if (!H5PEditor.File || !H5PEditor.AV) {
        return false;
    }

    H5PEditor._localH5pFilePickerPatched = true;
    injectIframeStyles(iframeWindow.document);

    // Patch generic File widget.
    const origFileAddFile = H5PEditor.File.prototype.addFile;
    H5PEditor.File.prototype.addFile = function(...args) {
        const result = origFileAddFile.apply(this, args);
        attachFileWidgetButton(this, this.field && this.field.type === 'image', strings);
        return result;
    };

    // Patch Image widget (overrides File.prototype.addFile).
    if (H5PEditor.widgets && H5PEditor.widgets.image && H5PEditor.widgets.image.prototype) {
        const origImageAddFile = H5PEditor.widgets.image.prototype.addFile;
        H5PEditor.widgets.image.prototype.addFile = function(...args) {
            const result = origImageAddFile.apply(this, args);
            attachFileWidgetButton(this, true, strings);
            return result;
        };
    }

    // Patch Audio/Video widget.
    const origAvAppendTo = H5PEditor.AV.prototype.appendTo;
    H5PEditor.AV.prototype.appendTo = function(...args) {
        const result = origAvAppendTo.apply(this, args);
        attachAvWidgetButton(this, strings);
        return result;
    };

    return true;
};

/**
 * Observe an H5P editor iframe until H5PEditor is ready and patched.
 *
 * @param {HTMLIFrameElement} iframe The H5P editor iframe.
 * @param {Object} strings Localized strings.
 */
const watchIframe = (iframe, strings) => {
    if (iframe.dataset.localH5pFilePickerWatched) {
        return;
    }
    iframe.dataset.localH5pFilePickerWatched = '1';

    let attempts = 0;
    const maxAttempts = 150;
    let timerId = null;

    const tryPatch = () => {
        try {
            if (patchH5PEditor(iframe.contentWindow, strings)) {
                if (timerId !== null) {
                    window.clearInterval(timerId);
                    timerId = null;
                }
                return true;
            }
        } catch (e) {
            // Iframe not ready or cross-origin; stop if max attempts reached.
        }
        return false;
    };

    if (tryPatch()) {
        return;
    }

    iframe.addEventListener('load', () => {
        tryPatch();
    });

    timerId = window.setInterval(() => {
        attempts += 1;
        if (tryPatch() || attempts >= maxAttempts) {
            window.clearInterval(timerId);
            timerId = null;
        }
    }, 100);
};

/**
 * Initialize the Moodle File Picker bridge for the H5P editor.
 */
export const init = async() => {
    const configEl = document.getElementById(CONFIG_ELEMENT_ID);
    if (!configEl || !configEl.dataset.config) {
        return;
    }

    try {
        filePickerConfig = JSON.parse(configEl.dataset.config);
    } catch (e) {
        return;
    }

    const [choosefrommoodle, choosefrommoodletitle, fetcherror] = await getStrings([
        {key: 'choosefrommoodle', component: 'local_h5pfilepicker'},
        {key: 'choosefrommoodletitle', component: 'local_h5pfilepicker'},
        {key: 'fetcherror', component: 'local_h5pfilepicker'},
    ]);

    const strings = {
        choosefrommoodle,
        choosefrommoodletitle,
        fetcherror,
    };

    const existingIframes = document.querySelectorAll(IFRAME_SELECTOR);
    if (existingIframes.length > 0) {
        existingIframes.forEach((iframe) => watchIframe(iframe, strings));
        return;
    }

    const observer = new MutationObserver(() => {
        const iframes = document.querySelectorAll(IFRAME_SELECTOR);
        if (iframes.length > 0) {
            iframes.forEach((iframe) => watchIframe(iframe, strings));
            observer.disconnect();
        }
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true,
    });
};
