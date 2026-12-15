document.querySelectorAll('.request-form-panel form').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!form.reportValidity()) {
            event.preventDefault();
            return;
        }

        const submit = form.querySelector('.request-submit');
        if (submit.disabled) {
            event.preventDefault();
            return;
        }

        submit.disabled = true;
        submit.querySelector('span:first-child').textContent = 'Envoi en cours…';
        submit.setAttribute('aria-busy', 'true');
    });
});
