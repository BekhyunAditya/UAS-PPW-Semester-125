'use strict';

const menuButton = document.querySelector('[data-menu-toggle]');
const mobileMenu = document.querySelector('[data-menu]');
if (menuButton && mobileMenu) {
    mobileMenu.dataset.enhanced = '';
    menuButton.addEventListener('click', () => {
        const expanded = menuButton.getAttribute('aria-expanded') === 'true';
        menuButton.setAttribute('aria-expanded', String(!expanded));
    });
}

const applicationForm = document.querySelector('[data-application-form]');
if (applicationForm) {
    const service = applicationForm.elements.jenis_layanan;
    const moduleFields = applicationForm.querySelector('[data-package-fields]');
    const requiredFields = moduleFields.querySelectorAll('[data-package-required]');
    const toggleModuleFields = () => {
        const isPackage = service.value === 'PAKET_MODUL';
        moduleFields.hidden = !isPackage;
        moduleFields.disabled = !isPackage;
        requiredFields.forEach(field => { field.required = isPackage; });
    };
    service.addEventListener('change', toggleModuleFields);
    toggleModuleFields();
}

const confirmation = document.querySelector('#confirm-action');
let pendingAction = null;

if (confirmation && typeof confirmation.showModal === 'function') {
    confirmation.addEventListener('close', () => {
        const action = pendingAction;
        pendingAction = null;
        if (!action || confirmation.returnValue !== 'confirm') return;
        action.form.dataset.confirmed = 'yes';
        action.form.requestSubmit(action.button ?? undefined);
        delete action.form.dataset.confirmed;
    });
}

document.addEventListener('submit', event => {
    const form = event.target;
    const button = event.submitter;
    if (!(form instanceof HTMLFormElement) || form.method !== 'post') return;

    if (form.dataset.confirm && form.dataset.confirmed !== 'yes') {
        event.preventDefault();
        if (confirmation && typeof confirmation.showModal === 'function') {
            pendingAction = { form, button };
            confirmation.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
            confirmation.returnValue = '';
            confirmation.showModal();
        } else if (window.confirm(form.dataset.confirm)) {
            form.dataset.confirmed = 'yes';
            form.requestSubmit(button ?? undefined);
            delete form.dataset.confirmed;
        }
        return;
    }

    form.setAttribute('aria-busy', 'true');
    if (button && !button.name) button.disabled = true;
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[aria-busy="true"]').forEach(form => {
        form.removeAttribute('aria-busy');
        form.querySelectorAll('button:disabled').forEach(button => { button.disabled = false; });
    });
});
