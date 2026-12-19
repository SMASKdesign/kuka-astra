/** Decorative feedback only: panels retain their article semantics and stable hit area. */
export function initialiseProcessPanelMotion() {
    const cards = document.querySelectorAll<HTMLElement>('#home-middle .home-visual-process-card');
    if (!cards.length) return () => undefined;

    const removers: Array<() => void> = [];
    const presses = new Map<HTMLElement, { id: number; x: number; y: number }>();
    const hover = window.matchMedia('(hover: hover) and (pointer: fine)');
    const listen = (target: EventTarget, name: string, handler: EventListener) => {
        target.addEventListener(name, handler, { passive: true });
        removers.push(() => target.removeEventListener(name, handler));
    };
    const release = (card: HTMLElement) => {
        presses.delete(card);
        delete card.dataset.processPressed;
    };
    const reset = () => cards.forEach(card => {
        release(card);
        delete card.dataset.processHover;
    });

    cards.forEach(card => {
        listen(card, 'pointerenter', event => {
            const pointer = event as PointerEvent;
            if (pointer.pointerType === 'mouse' && hover.matches) card.dataset.processHover = '';
        });
        listen(card, 'pointerleave', () => {
            release(card);
            delete card.dataset.processHover;
        });
        listen(card, 'pointerdown', event => {
            const pointer = event as PointerEvent;
            if (!pointer.isPrimary || pointer.button !== 0) return;
            presses.set(card, { id: pointer.pointerId, x: pointer.clientX, y: pointer.clientY });
            card.dataset.processPressed = '';
        });
    });
    const releasePointer = (event: Event) => {
        const pointer = event as PointerEvent;
        presses.forEach((press, card) => { if (press.id === pointer.pointerId) release(card); });
    };
    listen(window, 'pointerup', releasePointer);
    listen(window, 'pointercancel', releasePointer);
    listen(window, 'pointermove', event => {
        const pointer = event as PointerEvent;
        if (pointer.pointerType === 'mouse') return;
        presses.forEach((press, card) => {
            if (press.id === pointer.pointerId && Math.hypot(pointer.clientX - press.x, pointer.clientY - press.y) > 8) release(card);
        });
    });
    // Never capture a pointer or prevent default: native page scrolling/selection remains available.
    listen(window, 'scroll', () => presses.forEach((_press, card) => release(card)));
    listen(window, 'blur', reset);
    listen(window, 'pagehide', reset);
    listen(document, 'visibilitychange', () => { if (document.hidden) reset(); });
    listen(hover, 'change', reset);
    return () => { reset(); removers.forEach(remove => remove()); };
}
