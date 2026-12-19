/** Progressive enhancement: the server-rendered list remains readable without motion. */
export function initialiseHomeNewsTickers() {
    const cleanups: Array<() => void> = [];
    document.querySelectorAll<HTMLElement>('[data-news-ticker]').forEach(root => {
        const viewport = root.querySelector<HTMLElement>('.home-news-ticker__viewport')!;
        const track = root.querySelector<HTMLElement>('.home-news-ticker__track')!;
        const original = root.querySelector<HTMLElement>('[data-ticker-original]')!;
        if (original.children.length < 2 || !track.animate) return;

        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
        let animation: Animation | undefined;
        let clone: HTMLElement | undefined;
        let hovered = false;
        let focused = false;
        let disposed = false;
        let lastWidth = -1;
        const listeners: Array<() => void> = [];
        const listen = (target: EventTarget, type: string, handler: EventListener) => {
            target.addEventListener(type, handler);
            listeners.push(() => target.removeEventListener(type, handler));
        };
        const sync = () => {
            if (hovered || focused || document.hidden) animation?.pause();
            else animation?.play();
        };
        const reset = () => {
            animation?.cancel();
            animation = undefined;
            clone?.remove();
            clone = undefined;
            delete root.dataset.tickerMoving;
        };
        const rebuild = () => {
            if (disposed) return;
            reset();
            if (reduced.matches || focused || viewport.clientWidth <= 0) return;
            root.style.setProperty('--ticker-viewport', `${viewport.clientWidth}px`);
            root.dataset.tickerMoving = '';
            const distance = original.getBoundingClientRect().width;
            if (!distance) { reset(); return; }
            clone = original.cloneNode(true) as HTMLElement;
            clone.removeAttribute('data-ticker-original');
            clone.dataset.tickerClone = '';
            clone.setAttribute('aria-hidden', 'true');
            clone.querySelectorAll('a').forEach(a => a.tabIndex = -1);
            track.appendChild(clone);
            animation = track.animate([
                { transform: 'translateX(0)' },
                { transform: `translateX(-${distance}px)` },
            ], { duration: distance / 40 * 1000, iterations: Infinity, easing: 'linear' });
            sync();
        };
        listen(root, 'pointerenter', event => { if ((event as PointerEvent).pointerType === 'mouse') { hovered = true; sync(); } });
        listen(root, 'pointerleave', () => { hovered = false; sync(); });
        // Only original links enter keyboard focus; show their complete, untransformed list.
        listen(original, 'focusin', event => {
            if (!(event.target as Element).matches(':focus-visible')) return;
            focused = true;
            rebuild();
        });
        listen(original, 'focusout', event => {
            if (!focused) return;
            if (original.contains((event as FocusEvent).relatedTarget as Node | null)) return;
            focused = false;
            rebuild();
        });
        // Prevent a visual duplicate from taking focus and moving under a pointer click.
        listen(track, 'pointerdown', event => {
            if ((event.target as Element).closest('[data-ticker-clone]')) event.preventDefault();
        });
        listen(reduced, 'change', rebuild);
        listen(document, 'visibilitychange', sync);
        const observer = new ResizeObserver(() => {
            if (viewport.clientWidth === lastWidth) return;
            lastWidth = viewport.clientWidth;
            rebuild();
        });
        observer.observe(viewport);
        rebuild();
        void document.fonts?.ready.then(rebuild);
        cleanups.push(() => {
            disposed = true;
            observer.disconnect();
            listeners.forEach(remove => remove());
            reset();
            root.style.removeProperty('--ticker-viewport');
        });
    });
    return () => cleanups.forEach(cleanup => cleanup());
}
