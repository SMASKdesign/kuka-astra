/** Decorative feedback; only existing links are interactive. */
export function initialisePricePanelMotion() {
    const cards = document.querySelectorAll<HTMLElement>('#home-prices .home-visual-price-card, #home-middle .home-visual-reason-card, #home-middle .home-visual-item-card');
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
        delete card.dataset.pricePressed;
    };
    const reset = () => cards.forEach(card => {
        release(card);
        delete card.dataset.priceHover;
    });
    const inside = (card: HTMLElement, pointer: PointerEvent) => {
        const rect = card.getBoundingClientRect();
        const transform = window.getComputedStyle(card).transform;
        const y = transform === 'none' ? 0 : new DOMMatrixReadOnly(transform).m42;
        // Keep both the resting and moving bounds active, including during transitions.
        return pointer.clientX >= rect.left && pointer.clientX <= rect.right
            && pointer.clientY >= Math.min(rect.top, rect.top - y)
            && pointer.clientY <= Math.max(rect.bottom, rect.bottom - y);
    };

    cards.forEach(card => {
        listen(card, 'pointerenter', event => {
            const pointer = event as PointerEvent;
            if (pointer.pointerType === 'mouse' && hover.matches) card.dataset.priceHover = '';
        });
        listen(card, 'pointerleave', event => {
            if (inside(card, event as PointerEvent)) return;
            release(card);
            delete card.dataset.priceHover;
        });
        listen(card, 'pointerdown', event => {
            const pointer = event as PointerEvent;
            if (!pointer.isPrimary || pointer.button !== 0) return;
            if (pointer.pointerType !== 'mouse') delete card.dataset.priceHover;
            presses.set(card, { id: pointer.pointerId, x: pointer.clientX, y: pointer.clientY });
            card.dataset.pricePressed = '';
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
        if (pointer.pointerType === 'mouse') {
            cards.forEach(card => {
                const overCard = card.contains(pointer.target as Node);
                const overRestingEdge = 'priceHover' in card.dataset && pointer.target === card.parentElement;
                if (hover.matches && (overCard || overRestingEdge) && inside(card, pointer)) {
                    card.dataset.priceHover = '';
                } else {
                    delete card.dataset.priceHover;
                    if (presses.get(card)?.id === pointer.pointerId) release(card);
                }
            });
        } else {
            presses.forEach((press, card) => {
                if (press.id === pointer.pointerId && Math.hypot(pointer.clientX - press.x, pointer.clientY - press.y) > 8) release(card);
            });
        }
    });
    // Passive listeners leave scrolling, text selection, and link navigation untouched.
    listen(window, 'scroll', reset);
    listen(window, 'resize', reset);
    listen(window, 'blur', reset);
    listen(window, 'pagehide', reset);
    listen(document, 'visibilitychange', () => { if (document.hidden) reset(); });
    listen(hover, 'change', reset);
    return () => { reset(); removers.forEach(remove => remove()); };
}
