const focusableSelector = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

export function initialisePrivacyModal() {
    const modal = document.querySelector<HTMLElement>('[data-privacy-modal]');
    const panel = modal?.querySelector<HTMLElement>('[role="dialog"]');
    const scrollBody = modal?.querySelector<HTMLElement>('[data-privacy-modal-scroll]');
    const agreeButton = modal?.querySelector<HTMLButtonElement>('[data-privacy-modal-agree]');
    if (!modal || !panel || !scrollBody || !agreeButton) return;

    let trigger: HTMLElement | null = null;
    let reviewed = false;

    const updateReviewControls = () => {
        agreeButton.disabled = !reviewed;
        agreeButton.setAttribute('aria-disabled', String(!reviewed));
    };

    const markReviewed = () => {
        if (reviewed) return;
        reviewed = true;
        updateReviewControls();
        document.dispatchEvent(new CustomEvent('kuka:privacy-reviewed'));
    };

    const detectBottom = () => {
        if (reviewed) return;
        const remaining = scrollBody.scrollHeight - scrollBody.clientHeight - scrollBody.scrollTop;
        if (remaining <= 4) markReviewed();
    };

    const close = () => {
        if (modal.hidden) return;
        modal.hidden = true;
        document.body.classList.remove('is-privacy-modal-open');
        trigger?.focus();
        trigger = null;
    };

    const open = (source: HTMLElement) => {
        trigger = source;
        if (!reviewed) scrollBody.scrollTop = 0;
        updateReviewControls();
        modal.hidden = false;
        document.body.classList.add('is-privacy-modal-open');
        modal.querySelector<HTMLElement>('[data-privacy-modal-initial-focus]')?.focus();
        window.requestAnimationFrame(detectBottom);
    };

    updateReviewControls();
    scrollBody.addEventListener('scroll', detectBottom, { passive: true });

    document.addEventListener('kuka:privacy-reset', () => {
        reviewed = false;
        scrollBody.scrollTop = 0;
        updateReviewControls();
    });

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        const openButton = target?.closest<HTMLElement>('[data-privacy-modal-open]');
        if (openButton) {
            event.preventDefault();
            open(openButton);
        }
    });

    modal.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (target?.closest('[data-privacy-modal-agree]')) {
            if (!reviewed || agreeButton.disabled) return;
            document.dispatchEvent(new CustomEvent('kuka:privacy-agreed'));
            close();
            return;
        }
        if (target?.closest('[data-privacy-modal-close]')) close();
    });

    document.addEventListener('keydown', (event) => {
        if (modal.hidden) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }
        if (event.key !== 'Tab') return;

        const focusable = Array.from(panel.querySelectorAll<HTMLElement>(focusableSelector));
        if (focusable.length === 0) {
            event.preventDefault();
            panel.focus();
            return;
        }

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
