/**
 * Project showcase.
 *
 * Desktop: hovering or focusing a row cross-fades one image in a reserved rail
 * beside the list, so the preview never covers a title or link. Mobile: tapping
 * the title opens an inline panel with the screenshot, summary and links
 * instead of leaving the page.
 *
 * The markup remains a normal list of links without JavaScript; this module
 * only adds the preview and the inline disclosure.
 */

const DESKTOP_QUERY = '(min-width: 900px) and (hover: hover) and (pointer: fine)';
const MOBILE_QUERY = '(max-width: 899px), (hover: none), (pointer: coarse)';

export function initProjectShowcase() {
    const root = document.querySelector('[data-project-showcase]');

    if (!root) {
        return () => {};
    }

    const rows = Array.from(root.querySelectorAll('[data-project-row]'));
    const preview = root.querySelector('[data-project-preview]');
    const previewImages = new Map();

    preview?.querySelectorAll('[data-project-preview-image]').forEach((image) => {
        previewImages.set(image.dataset.projectPreviewImage, image);
    });

    const desktop = window.matchMedia(DESKTOP_QUERY);
    const mobile = window.matchMedia(MOBILE_QUERY);
    const controller = new AbortController();
    const { signal } = controller;

    let activeRow = null;
    let openRow = null;

    // Decode the preview images up front so the first hover never shows an
    // empty frame while the browser is still fetching a lazy image.
    preview?.querySelectorAll('img').forEach((image) => {
        image.loading = 'eager';
        image.decode?.().catch(() => {});
    });

    const activate = (row) => {
        if (!desktop.matches || !preview) {
            return;
        }

        activeRow = row;
        root.classList.add('is-previewing');

        rows.forEach((candidate) => {
            candidate.classList.toggle('is-dim', candidate !== row);
            candidate.classList.toggle('is-active', candidate === row);
        });

        const slug = row.dataset.projectSlug;

        previewImages.forEach((image, key) => {
            image.classList.toggle('is-active', key === slug);
        });
    };

    const deactivate = () => {
        activeRow = null;
        root.classList.remove('is-previewing');

        rows.forEach((row) => {
            row.classList.remove('is-dim', 'is-active');
        });

        previewImages.forEach((image) => {
            image.classList.remove('is-active');
        });
    };

    const closeRow = (row) => {
        const link = row.querySelector('[data-project-link]');
        const panel = row.querySelector('[data-project-inline]');

        row.classList.remove('is-open');
        link?.setAttribute('aria-expanded', 'false');

        if (panel) {
            panel.inert = true;
            panel.setAttribute('aria-hidden', 'true');
        }

        if (openRow === row) {
            openRow = null;
        }
    };

    const openInline = (row) => {
        if (openRow && openRow !== row) {
            closeRow(openRow);
        }

        const link = row.querySelector('[data-project-link]');
        const panel = row.querySelector('[data-project-inline]');

        row.classList.add('is-open');
        link?.setAttribute('aria-expanded', 'true');

        if (panel) {
            panel.inert = false;
            panel.setAttribute('aria-hidden', 'false');
        }

        openRow = row;
    };

    const toggleInline = (row) => {
        if (row.classList.contains('is-open')) {
            closeRow(row);
        } else {
            openInline(row);
        }
    };

    const syncMode = () => {
        const isMobile = mobile.matches;

        deactivate();

        rows.forEach((row) => {
            const link = row.querySelector('[data-project-link]');
            const panel = row.querySelector('[data-project-inline]');

            if (!link || !panel) {
                return;
            }

            if (isMobile) {
                link.setAttribute('aria-controls', panel.id);
                link.setAttribute('aria-expanded', row.classList.contains('is-open') ? 'true' : 'false');

                return;
            }

            link.removeAttribute('aria-controls');
            link.removeAttribute('aria-expanded');
            closeRow(row);
            panel.inert = true;
            panel.setAttribute('aria-hidden', 'true');
        });
    };

    const onRootClick = (event) => {
        if (!mobile.matches) {
            return;
        }

        const link = event.target.closest('[data-project-link]');

        if (!link) {
            return;
        }

        event.preventDefault();

        const row = link.closest('[data-project-row]');

        if (row) {
            toggleInline(row);
        }
    };

    const onKeydown = (event) => {
        if (event.key !== 'Escape' || !openRow) {
            return;
        }

        const row = openRow;
        closeRow(row);
        row.querySelector('[data-project-link]')?.focus({ preventScroll: true });
    };

    root.addEventListener('click', onRootClick, { signal });
    root.addEventListener('pointerleave', deactivate, { signal });
    document.addEventListener('keydown', onKeydown, { signal });

    rows.forEach((row) => {
        row.addEventListener('pointerenter', () => activate(row), { signal });
        row.addEventListener('focusin', () => activate(row), { signal });
        row.addEventListener('focusout', (event) => {
            if (!row.contains(event.relatedTarget) && activeRow === row) {
                deactivate();
            }
        }, { signal });
    });

    const onDesktopChange = () => {
        deactivate();
        syncMode();
    };

    desktop.addEventListener('change', onDesktopChange);
    mobile.addEventListener('change', syncMode);

    syncMode();

    return () => {
        controller.abort();
        desktop.removeEventListener('change', onDesktopChange);
        mobile.removeEventListener('change', syncMode);
    };
}
