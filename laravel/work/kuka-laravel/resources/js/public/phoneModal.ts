const desktopPhoneMedia = window.matchMedia('(min-width: 601px)');

export function initialiseFooterPhoneModal(): void {
    const modal = document.querySelector<HTMLDialogElement>('[data-footer-phone-modal]');
    const closeButton = modal?.querySelector<HTMLButtonElement>('[data-footer-phone-modal-close]');
    const triggers = Array.from(document.querySelectorAll<HTMLButtonElement>('[data-footer-phone-modal-trigger]'));

    if (!modal || !closeButton || triggers.length === 0 || typeof modal.showModal !== 'function') return;

    let activeTrigger: HTMLButtonElement | null = null;

    const close = () => {
        if (modal.open) modal.close();
    };

    const open = (trigger: HTMLButtonElement) => {
        if (!desktopPhoneMedia.matches || modal.open) return;

        activeTrigger = trigger;
        document.body.classList.add('is-footer-phone-modal-open');
        modal.showModal();
        closeButton.focus();
    };

    triggers.forEach((trigger) => trigger.addEventListener('click', () => open(trigger)));
    closeButton.addEventListener('click', close);
    modal.addEventListener('cancel', (event) => {
        event.preventDefault();
        close();
    });
    modal.addEventListener('click', (event) => {
        if (event.target === modal) close();
    });
    modal.addEventListener('close', () => {
        document.body.classList.remove('is-footer-phone-modal-open');
        activeTrigger?.focus();
        activeTrigger = null;
    });
    desktopPhoneMedia.addEventListener('change', () => {
        if (!desktopPhoneMedia.matches) close();
    });
}

initialiseFooterPhoneModal();
