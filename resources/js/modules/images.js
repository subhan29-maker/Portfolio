/**
 * Swaps in a placeholder when an image exists but cannot be decoded.
 * The Blade image component resolves missing files on the server; this is the
 * client-side safety net for corrupt or unsupported files.
 */
export function initImageFallbacks() {
    const swap = (image) => {
        const fallback = image.dataset.fallback;

        if (!fallback || image.dataset.fallbackApplied === 'true') {
            return;
        }

        image.dataset.fallbackApplied = 'true';
        image.src = fallback;
    };

    const handleError = (event) => {
        const image = event.target;

        if (image instanceof HTMLImageElement) {
            swap(image);
        }
    };

    document.addEventListener('error', handleError, true);

    document.querySelectorAll('img[data-fallback]').forEach((image) => {
        if (image.complete && image.naturalWidth === 0) {
            swap(image);
        }
    });

    return () => document.removeEventListener('error', handleError, true);
}
