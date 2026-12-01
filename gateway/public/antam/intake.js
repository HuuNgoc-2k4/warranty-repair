const form = document.getElementById('intake-form');
const panels = [...form.querySelectorAll('.intake-step')];
const steps = [...form.querySelectorAll('[data-step]')];
const previous = form.querySelector('#previous-step');
const next = form.querySelector('#next-step');
const submit = form.querySelector('#submit-ticket');
let active = 0;

function showStep(index, focus = true) {
    active = index;
    panels.forEach((panel, i) => panel.hidden = i !== index);
    steps.forEach((button, i) => {
        if (i === index) button.setAttribute('aria-current', 'step');
        else button.removeAttribute('aria-current');
    });
    previous.hidden = index === 0;
    next.hidden = index === panels.length - 1;
    submit.hidden = !next.hidden;
    if (focus) panels[index].querySelector('h2').focus();
}

function moveTo(index) {
    for (let i = active; i < index; i++) {
        const invalid = panels[i].querySelector(':invalid');
        if (invalid) {
            showStep(i, false);
            invalid.reportValidity();
            return;
        }
    }
    showStep(index);
}

function updateReceipt() {
    const fields = form.elements;
    const device = fields.serial.selectedOptions[0]?.dataset;
    const warranty = form.querySelector('#device-warranty');
    warranty.hidden = !device?.warranty;
    warranty.textContent = device?.warranty ?? '';
    const part = fields.part_id.selectedOptions[0]?.dataset.name;
    const values = {
        model: device?.model, warranty: device?.warranty, serial: fields.serial.value,
        customer: fields.customer.value, phone: fields.phone.value, issue: fields.issue.value,
        part: part && [part, fields.qty.value].filter(Boolean).join(' × ')
    };
    form.querySelectorAll('[data-preview]').forEach(line => {
        line.textContent = values[line.dataset.preview]?.trim() || '—';
    });
}

steps.forEach((button, index) => button.addEventListener('click', () => moveTo(index)));
next.addEventListener('click', () => moveTo(active + 1));
previous.addEventListener('click', () => showStep(active - 1));
form.addEventListener('submit', event => {
    if (active < panels.length - 1) {
        event.preventDefault();
        moveTo(active + 1);
        return;
    }
    const invalid = form.querySelector(':invalid');
    if (invalid) {
        event.preventDefault();
        showStep(panels.indexOf(invalid.closest('.intake-step')), false);
        invalid.reportValidity();
    }
});
form.addEventListener('input', updateReceipt);
form.addEventListener('change', updateReceipt);
form.noValidate = true;
form.querySelector('.intake-steps').hidden = false;
form.querySelector('.receipt').hidden = false;
showStep(0, false);
updateReceipt();
