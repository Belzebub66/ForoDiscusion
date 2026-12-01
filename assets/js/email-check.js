const emailCheckForm = document.querySelector('#email-check-form');

if (emailCheckForm) {
    const result = document.querySelector('#email-check-result');
    const submitButton = emailCheckForm.querySelector('button[type="submit"]');

    emailCheckForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        result.textContent = '';
        submitButton.disabled = true;

        try {
            const response = await fetch(emailCheckForm.action, {
                method: 'POST',
                body: new FormData(emailCheckForm),
                headers: { Accept: 'text/plain' },
                credentials: 'same-origin',
            });
            const answer = (await response.text()).trim();

            if (!response.ok || !['Sí', 'No'].includes(answer)) {
                throw new Error('No se pudo completar la comprobación.');
            }

            result.textContent = answer;
            result.className = `mt-3 mb-0 alert ${answer === 'Sí' ? 'alert-success' : 'alert-warning'}`;
        } catch (error) {
            result.textContent = error instanceof Error
                ? error.message
                : 'No se pudo completar la comprobación.';
            result.className = 'mt-3 mb-0 alert alert-danger';
        } finally {
            submitButton.disabled = false;
        }
    });
}
