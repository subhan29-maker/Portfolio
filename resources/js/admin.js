/**
 * Boot the interactive parts of the admin dashboard.
 *
 * Everything here is progressive enhancement: forms submit, navigate and
 * delete without JavaScript, so the dashboard stays usable if a script fails
 * to load. Each helper exits early when its markup is not present.
 */

/**
 * Ask for confirmation before a destructive form is submitted.
 *
 * Any button (or submit control) carrying data-confirm is checked first, and
 * the message is read from the attribute.
 */
const initConfirmations = () => {
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const trigger = event.submitter instanceof HTMLElement ? event.submitter : null;
        const message = trigger?.dataset.confirm ?? form.dataset.confirm;

        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });
};

/**
 * Toggle the sidebar drawer on narrow screens.
 */
const initNavigation = () => {
    const shell = document.querySelector('[data-admin-shell]');
    const toggle = document.querySelector('[data-nav-toggle]');

    if (!(shell instanceof HTMLElement) || !(toggle instanceof HTMLElement)) {
        return;
    }

    let scrim = null;

    const setOpen = (open) => {
        shell.classList.toggle('is-nav-open', open);
        toggle.setAttribute('aria-expanded', String(open));

        if (open && !scrim) {
            scrim = document.createElement('div');
            scrim.className = 'admin-scrim';
            scrim.addEventListener('click', () => setOpen(false));
            shell.append(scrim);
        } else if (!open && scrim) {
            scrim.remove();
            scrim = null;
        }
    };

    toggle.addEventListener('click', () => {
        setOpen(!shell.classList.contains('is-nav-open'));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && shell.classList.contains('is-nav-open')) {
            setOpen(false);
        }
    });
};

/**
 * Show a live preview of a picture as soon as a file is chosen, so the person
 * uploading can see what will replace the current image before saving.
 */
const initPreviews = () => {
    document.querySelectorAll('input[type="file"][data-preview-target]').forEach((input) => {
        const target = document.querySelector(input.dataset.previewTarget);

        if (!(target instanceof HTMLImageElement)) {
            return;
        }

        const original = target.getAttribute('src');
        const wasHidden = target.hasAttribute('hidden');
        let objectUrl = null;

        input.addEventListener('change', () => {
            const [file] = input.files ?? [];

            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }

            if (!file) {
                target.setAttribute('src', original ?? '');
                target.toggleAttribute('hidden', wasHidden);
                return;
            }

            objectUrl = URL.createObjectURL(file);
            target.src = objectUrl;
            target.hidden = false;
        });
    });
};

/**
 * Copy a media URL to the clipboard.
 *
 * The URL is shown in a prompt when the Clipboard API is unavailable, so the
 * control still works on older browsers and non-secure contexts.
 */
const initMediaCopy = () => {
    document.querySelectorAll('[data-copy-value]').forEach((button) => {
        if (!(button instanceof HTMLElement)) {
            return;
        }

        button.addEventListener('click', async () => {
            const value = button.dataset.copyValue ?? '';

            if (value === '') {
                return;
            }

            try {
                await navigator.clipboard.writeText(value);

                const original = button.textContent;
                button.textContent = 'Copied';
                window.setTimeout(() => {
                    button.textContent = original;
                }, 1600);
            } catch {
                window.prompt('Copy this URL:', value);
            }
        });
    });
};

/**
 * Let a picture-only input act on a form it does not live in, which is how
 * "use the default picture again" is wired to its own small form.
 */
const initSingleFileForms = () => {
    document.querySelectorAll('form[data-submit-on-change]').forEach((form) => {
        form.addEventListener('change', () => form.requestSubmit());
    });
};

/**
 * Format a byte count for the file-size guard. The server is still the source
 * of truth; this only keeps an obviously oversized file from being uploaded.
 */
const formatBytes = (bytes) => {
    const megabytes = bytes / (1024 * 1024);

    return `${Number.isInteger(megabytes) ? megabytes : megabytes.toFixed(1)} MB`;
};

/**
 * Stop a file that is larger than the server ceiling before the browser sends
 * it. Without JavaScript the same file is still rejected by Laravel or PHP.
 */
const initFileSizeGuards = () => {
    document.querySelectorAll('input[type="file"][data-max-bytes]').forEach((input) => {
        const maxBytes = Number(input.dataset.maxBytes);

        if (!Number.isFinite(maxBytes) || maxBytes <= 0) {
            return;
        }

        const maxLabel = input.dataset.maxLabel || formatBytes(maxBytes);

        const validate = () => {
            const [file] = input.files ?? [];

            if (file && file.size > maxBytes) {
                input.setCustomValidity(
                    `The selected file is ${formatBytes(file.size)}. Choose a file up to ${maxLabel}.`,
                );

                return false;
            }

            input.setCustomValidity('');

            return true;
        };

        input.addEventListener('change', () => {
            if (!validate()) {
                input.reportValidity();
            }
        });

        input.form?.addEventListener('submit', (event) => {
            if (!validate()) {
                event.preventDefault();
                input.reportValidity();
            }
        });
    });
};

/**
 * Keep one save bar in sync with every form marked data-save-form.
 *
 * The bar is rendered by Blade on the list screens and added here to the
 * existing edit/create forms, so no-JavaScript submits keep their original
 * buttons. While JavaScript is available the form also gains a dirty-state
 * indicator, a repeat-submit guard and a beforeunload warning.
 */
const initSaveForms = () => {
    const forms = Array.from(document.querySelectorAll('form[data-save-form]'));

    if (forms.length === 0) {
        return;
    }

    const hasSuccess = document.body.hasAttribute('data-save-success');
    const hasError = document.body.hasAttribute('data-save-error');
    const states = new Map();

    const ensureLabel = (button) => {
        let label = button.querySelector('[data-save-button-label]');

        if (label) {
            return label;
        }

        label = document.createElement('span');
        label.setAttribute('data-save-button-label', '');

        Array.from(button.childNodes).forEach((node) => {
            if (node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== '') {
                label.append(node);
            }
        });

        if (label.textContent.trim() === '') {
            label.textContent = button.dataset.labelDefault || 'Save Changes';
        }

        button.append(label);

        return label;
    };

    const serialize = (form) => {
        const entries = [];

        new FormData(form).forEach((value, key) => {
            if (key === '_token' || key === '_method') {
                return;
            }

            entries.push(
                value instanceof File
                    ? `${key}:file:${value.name}:${value.size}:${value.lastModified}`
                    : `${key}:${value}`,
            );
        });

        return entries.sort().join('|');
    };

    const createState = (form) => {
        let bar = form.querySelector('[data-save-bar]');

        if (!bar) {
            bar = document.createElement('div');
            bar.className = 'admin-save-bar';
            bar.setAttribute('data-save-bar', '');
            bar.dataset.state = 'clean';
            bar.innerHTML = `
                <div class="admin-save-bar__status" data-save-state>
                    <span class="admin-save-bar__dot" aria-hidden="true"></span>
                    <span data-save-state-text>All changes saved</span>
                </div>
                <div class="admin-save-bar__actions">
                    <button
                        class="btn btn--primary"
                        type="submit"
                        data-save-button
                        data-label-default="Save Changes"
                        data-label-saving="Saving..."
                        data-label-success="Saved Successfully"
                        data-label-error="Save Failed — Try Again"
                    >
                        <span data-save-button-label>Save Changes</span>
                    </button>
                </div>
            `;
            form.prepend(bar);
        }

        const stateText = bar.querySelector('[data-save-state-text]');
        const buttonStates = new Map();

        form.querySelectorAll('[data-save-button]').forEach((button) => {
            const label = ensureLabel(button);
            const original = (button.dataset.labelDefault || label.textContent || 'Save Changes').trim();

            buttonStates.set(button, { label, original });
        });

        let initial = serialize(form);
        let submitting = false;
        let serverError = hasError;
        let dirty = hasError;
        let resetTimer = null;

        const setState = (state, text) => {
            bar.dataset.state = state;

            if (stateText) {
                stateText.textContent = text;
            }
        };

        const setButtons = (text, disabled) => {
            buttonStates.forEach(({ label, original }, button) => {
                label.textContent = text ?? original;
                button.disabled = disabled;
                button.setAttribute('aria-disabled', String(disabled));
            });
        };

        const setUnsaved = (unsaved) => {
            if (unsaved) {
                form.dataset.unsaved = '1';
            } else {
                delete form.dataset.unsaved;
            }
        };

        const markDirty = () => {
            if (submitting) {
                return;
            }

            dirty = true;
            setUnsaved(true);
            setState('dirty', 'Unsaved changes');
            setButtons(null, false);
        };

        const markClean = () => {
            dirty = false;
            setUnsaved(false);
            setState('clean', 'All changes saved');
            setButtons(null, false);
        };

        const refresh = () => {
            if (submitting) {
                return;
            }

            if (serverError) {
                markDirty();

                return;
            }

            if (serialize(form) === initial) {
                markClean();
            } else {
                markDirty();
            }
        };

        const submit = (event) => {
            if (form.dataset.submitting === '1') {
                event.preventDefault();

                return;
            }

            form.dataset.submitting = '1';
            submitting = true;
            setUnsaved(true);
            setState('saving', 'Saving changes...');
            setButtons('Saving...', true);
            form.setAttribute('aria-busy', 'true');

            window.clearTimeout(resetTimer);
            resetTimer = window.setTimeout(() => {
                if (!form.isConnected) {
                    return;
                }

                submitting = false;
                delete form.dataset.submitting;
                form.removeAttribute('aria-busy');
                setButtons(null, false);
                setState('error', 'Save is taking longer than expected — try again');
                setUnsaved(true);
            }, 30000);
        };

        const restore = () => {
            if (!submitting) {
                return;
            }

            submitting = false;
            delete form.dataset.submitting;
            form.removeAttribute('aria-busy');
            setButtons(null, false);
            setState(dirty ? 'dirty' : 'clean', dirty ? 'Unsaved changes' : 'All changes saved');
        };

        if (serverError) {
            setUnsaved(true);
            setState('error', 'Save failed — fix the highlighted fields');
            setButtons('Save Failed — Try Again', false);
            resetTimer = window.setTimeout(() => {
                if (!form.isConnected) {
                    return;
                }

                setButtons(null, false);
                setState('error', 'Unsaved changes — fix the errors and save again');
            }, 6000);
        } else if (hasSuccess) {
            setUnsaved(false);
            setState('saved', 'Saved successfully');
            setButtons('Saved Successfully', false);
            resetTimer = window.setTimeout(() => {
                if (!form.isConnected) {
                    return;
                }

                setButtons(null, false);
                setState('clean', 'All changes saved');
            }, 3500);
        } else {
            markClean();
        }

        return { refresh, restore, submit };
    };

    forms.forEach((form) => {
        states.set(form, createState(form));
    });

    const stateFor = (target) => {
        if (!(target instanceof HTMLElement) || !(target.form instanceof HTMLFormElement)) {
            return null;
        }

        return states.get(target.form) ?? null;
    };

    document.addEventListener('input', (event) => stateFor(event.target)?.refresh());
    document.addEventListener('change', (event) => stateFor(event.target)?.refresh());

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
            return;
        }

        states.get(form)?.submit(event);
    });

    window.addEventListener('beforeunload', (event) => {
        if (document.querySelector('form[data-save-form][data-submitting="1"]')) {
            return;
        }

        if (document.querySelector('form[data-save-form][data-unsaved="1"]')) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    window.addEventListener('pageshow', () => {
        states.forEach((state) => state.restore());
    });
};

const boot = () => {
    initConfirmations();
    initSaveForms();
    initNavigation();
    initPreviews();
    initMediaCopy();
    initSingleFileForms();
    initFileSizeGuards();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
