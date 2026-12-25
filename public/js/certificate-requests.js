document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('certificate-request-form');
    const purpose = document.getElementById('purpose');
    const otherField = document.getElementById('other-purpose-field');
    const otherInput = document.getElementById('other-purpose');

    const updatePurpose = () => {
        const show = purpose.value === 'other';
        otherField.hidden = !show;
        otherInput.disabled = !show;
        if (!show) otherInput.value = '';
    };
    purpose.addEventListener('change', updatePurpose);
    form.addEventListener('reset', () => queueMicrotask(updatePurpose));
    updatePurpose();

    const modal = document.getElementById('cancel-confirmation-modal');
    const cancelForm = document.getElementById('cancel-certificate-form');
    document.querySelectorAll('[data-testid="cancel-request-button"]').forEach((button) => {
        button.addEventListener('click', () => {
            cancelForm.action = button.dataset.cancelUrl;
            modal.showModal();
        });
    });
    document.querySelector('[data-testid="dismiss-cancel-button"]')
        .addEventListener('click', () => modal.close());
});
