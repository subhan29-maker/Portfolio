/**
 * Contact form ergonomics.
 *
 * The server remains the only authority on validity. This module prevents a
 * double submission, gives immediate feedback while the request is in flight,
 * and leaves the form fully usable without JavaScript.
 */
export function initContactForm() {
    const form = document.querySelector('[data-contact-form]');

    if (!form) {
        return () => {};
    }

    const submitButton = form.querySelector('[data-submit-button]');
    const label = submitButton?.querySelector('.btn__label');

    const onSubmit = () => {
        if (!submitButton || submitButton.disabled) {
            return;
        }

        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');
        submitButton.classList.add('is-sending');

        if (label) {
            label.textContent = 'Sending...';
        }
    };

    form.addEventListener('submit', onSubmit);

    return () => {
        form.removeEventListener('submit', onSubmit);
    };
}
