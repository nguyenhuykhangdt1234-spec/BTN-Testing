document.addEventListener('DOMContentLoaded', () => {
    const method = document.getElementById('preferred-contact-method');
    if (!method) return;

    const fields = document.querySelectorAll('[data-contact-method]');
    const update = () => {
        fields.forEach((field) => {
            const selected = field.dataset.contactMethod === method.value;
            field.classList.toggle('is-preferred', selected);
            const note = field.querySelector('[data-contact-note]');
            if (note) note.textContent = selected ? 'Ưu tiên' : 'Bổ sung';
        });
    };

    method.addEventListener('change', update);
    update();
});
