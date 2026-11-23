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
                window.location.assign(result.redirect ?? '/');
                return;
            }
            showErrors(form, result.message, result.errors ?? {});
        } catch {
            showErrors(form, 'Something went wrong. Please try again.', {});
        } finally {
            button.disabled = false;
        }
    });
});

function clearErrors(form) {
    form.querySelector('[data-role="error"]').hidden = true;
    form.querySelectorAll('[aria-invalid]').forEach((field) => field.removeAttribute('aria-invalid'));
}

function showErrors(form, message, errors) {
    const alert = form.querySelector('[data-role="error"]');
    const fieldMessages = Object.values(errors);
    // textContent, never innerHTML: messages can contain user input such as the username.
    alert.textContent = fieldMessages.length > 0 ? fieldMessages.join(' ') : message;
    alert.hidden = false;

    const fields = Object.keys(errors)
        .map((name) => form.elements.namedItem(name))
        .filter((field) => field instanceof HTMLInputElement);
    fields.forEach((field) => field.setAttribute('aria-invalid', 'true'));
    fields[0]?.focus();
}
