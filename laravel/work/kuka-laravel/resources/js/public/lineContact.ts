export function initialiseLineContact(): void {
    const modal = document.querySelector<HTMLElement>('[data-line-modal]');
    if (!modal) return;

    const closeButton = modal.querySelector<HTMLButtonElement>('.line-contact-modal__panel [data-line-modal-close]');
    let trigger: HTMLElement | null = null;

    const close = () => {
        modal.hidden = true;
        document.body.classList.remove('is-line-modal-open');
        trigger?.focus();
        trigger = null;
    };
    const open = (source: HTMLElement) => {
        trigger = source;
        modal.hidden = false;
        document.body.classList.add('is-line-modal-open');
        closeButton?.focus();
    };

    document.querySelectorAll<HTMLElement>('[data-line-action]').forEach((action) => {
        action.addEventListener('click', (event) => {
            if (!window.matchMedia('(min-width: 769px)').matches) return;
            event.preventDefault();
            open(action);
        });
    });
    modal.querySelectorAll<HTMLElement>('[data-line-modal-close]').forEach((button) => button.addEventListener('click', close));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) close();
        if (event.key !== 'Tab' || modal.hidden) return;

        const focusable = Array.from(
            modal.querySelectorAll<HTMLElement>('button:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])'),
        ).filter((element) => !element.hasAttribute('hidden'));
        if (focusable.length === 0) return;

        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
}
