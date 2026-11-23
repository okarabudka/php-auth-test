'use strict';

// Submits every form[data-ajax] with fetch and shows the JSON error, or follows the redirect on success.
document.querySelectorAll('form[data-ajax]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = form.querySelector('button[type="submit"]');
        clearErrors(form);
        button.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-CSRF-Token': form.elements.csrf_token.value },
                credentials: 'same-origin',
            });
            const result = await response.json();

            if (result.status === 'ok') {
                window.location.assign(result.data?.redirect ?? '/');
                return;
            }
            showError(form, result.code, result.message);
        } catch {
            showError(form, 'main', 'Something went wrong. Please try again.');
        } finally {
            button.disabled = false;
        }
    });
});

function clearErrors(form) {
    form.querySelector('[data-role="error"]').hidden = true;
    form.querySelectorAll('[aria-invalid]').forEach((field) => field.removeAttribute('aria-invalid'));
}

function showError(form, fieldName, message) {
    const alert = form.querySelector('[data-role="error"]');
    // textContent, never innerHTML: messages can contain user input such as the username.
    alert.textContent = message;
    alert.hidden = false;

    const field = fieldName ? form.elements.namedItem(fieldName) : null;
    if (field instanceof HTMLInputElement) {
        field.setAttribute('aria-invalid', 'true');
        field.focus();
    }
}
