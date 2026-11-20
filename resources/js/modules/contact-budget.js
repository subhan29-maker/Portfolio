/**
 * Contact budget selector.
 *
 * The select keeps its native behaviour and remains the submitted field. A
 * visitor choosing "Custom range" gets a text field in its place; the server
 * still validates and normalises the value, and the preset options stay intact.
 */
const CUSTOM_VALUE = 'custom';

export function initContactBudget(form) {
    const field = form.querySelector('[data-budget-field]');

    if (!field || field.dataset.budgetReady === 'true') {
        return () => {};
    }

    const select = field.querySelector('select[name="budget"]');
    const selectWrap = field.querySelector('[data-budget-select]');
    const customWrap = field.querySelector('[data-budget-custom]');
    const input = field.querySelector('input[name="custom_budget"]');
    const back = field.querySelector('[data-budget-back]');

    if (!select || !selectWrap || !customWrap || !input) {
        return () => {};
    }

    field.dataset.budgetReady = 'true';

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let focusTimer = 0;

    const setAccessibility = (element, hidden) => {
        element.toggleAttribute('inert', hidden);
        element.setAttribute('aria-hidden', hidden ? 'true' : 'false');
    };

    const apply = (isCustom, { focus = false } = {}) => {
        field.classList.toggle('is-custom', isCustom);
        setAccessibility(selectWrap, isCustom);
        setAccessibility(customWrap, !isCustom);

        if (!isCustom && select.value === CUSTOM_VALUE) {
            select.value = '';
        }

        if (!focus) {
            return;
        }

        window.clearTimeout(focusTimer);
        focusTimer = window.setTimeout(() => {
            if (isCustom) {
                input.focus({ preventScroll: true });
            } else {
                select.focus({ preventScroll: true });
            }
        }, reducedMotion.matches ? 0 : 180);
    };

    const initialCustom = field.classList.contains('is-custom')
        || select.value === CUSTOM_VALUE;

    apply(initialCustom);

    const onChange = () => {
        const isCustom = select.value === CUSTOM_VALUE;
        apply(isCustom, { focus: isCustom });
    };

    const onBack = (event) => {
        event.preventDefault();
        select.value = '';
        apply(false, { focus: true });
    };

    const onKeydown = (event) => {
        if (event.key === 'Escape' && field.classList.contains('is-custom')) {
            event.preventDefault();
            select.value = '';
            apply(false, { focus: true });
        }
    };

    select.addEventListener('change', onChange);
    input.addEventListener('keydown', onKeydown);
    back?.addEventListener('click', onBack);

    return () => {
        window.clearTimeout(focusTimer);
        select.removeEventListener('change', onChange);
        input.removeEventListener('keydown', onKeydown);
        back?.removeEventListener('click', onBack);
        field.removeAttribute('data-budget-ready');
    };
}
