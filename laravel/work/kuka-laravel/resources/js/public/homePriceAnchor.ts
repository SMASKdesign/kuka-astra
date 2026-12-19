/** Align the Japanese home price anchor below the measured sticky header. */
export function initialiseHomePriceAnchor(): () => void {
    if (document.body.dataset.page !== 'home' || document.body.dataset.locale !== 'ja') return () => undefined;
    const header = document.querySelector<HTMLElement>('.site-header');
    const section = document.querySelector<HTMLElement>('#home-prices');
    const hero = document.querySelector<HTMLElement>('.home-visual-hero');
    if (!header || !section) return () => undefined;

    const root = document.documentElement;
    const originalPadding = root.style.getPropertyValue('scroll-padding-top');
    const originalPriority = root.style.getPropertyPriority('scroll-padding-top');
    const navigation = window.performance.getEntriesByType('navigation')[0] as PerformanceNavigationTiming | undefined;
    let initialAnchor = window.location.hash === '#home-prices' && navigation?.type !== 'back_forward';
    let frame = 0;
    let alignRequested = false;
    const isAligned = () => window.location.hash === '#home-prices'
        && Math.abs(section.getBoundingClientRect().top - header.getBoundingClientRect().height) <= 2;
    let aligned = isAligned();
    const measure = () => {
        // Replace the stylesheet's estimate, rather than adding another offset.
        root.style.setProperty('scroll-padding-top', `${header.getBoundingClientRect().height}px`);
    };
    const schedule = (align: boolean) => {
        alignRequested ||= align;
        if (frame) return;
        // Let the existing hero sizing and ResizeObservers finish first.
        frame = window.requestAnimationFrame(() => {
            frame = window.requestAnimationFrame(() => {
                frame = 0;
                measure();
                if (alignRequested && window.location.hash === '#home-prices') {
                    section.scrollIntoView({ block: 'start', behavior: 'instant' });
                }
                alignRequested = false;
                aligned = isAligned();
            });
        });
    };
    const onScroll = () => {
        if (!frame) aligned = isAligned();
    };
    const onResize = () => schedule(aligned);
    const onIntent = () => {
        initialAnchor = false;
        alignRequested = false;
        aligned = false;
    };
    const onKey = (event: KeyboardEvent) => {
        if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' ', 'Tab', 'Enter'].includes(event.key)) onIntent();
    };
    const onLoad = () => {
        schedule(initialAnchor);
        initialAnchor = false;
    };
    const onPageShow = (event: PageTransitionEvent) => {
        // Back/forward cache restores the reader's position; don't replace it.
        if (event.persisted) {
            initialAnchor = false;
            alignRequested = false;
            aligned = false;
            schedule(false);
        }
    };

    measure();
    const observer = new ResizeObserver(onResize);
    observer.observe(header);
    if (hero) observer.observe(hero);
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onResize);
    window.visualViewport?.addEventListener('resize', onResize);
    window.addEventListener('wheel', onIntent, { passive: true });
    window.addEventListener('touchstart', onIntent, { passive: true });
    window.addEventListener('pointerdown', onIntent, { passive: true });
    window.addEventListener('keydown', onKey);
    window.addEventListener('pageshow', onPageShow);
    if (document.readyState === 'complete') onLoad();
    else window.addEventListener('load', onLoad, { once: true });

    return () => {
        observer.disconnect();
        window.cancelAnimationFrame(frame);
        window.removeEventListener('load', onLoad);
        window.removeEventListener('scroll', onScroll);
        window.removeEventListener('resize', onResize);
        window.visualViewport?.removeEventListener('resize', onResize);
        window.removeEventListener('wheel', onIntent);
        window.removeEventListener('touchstart', onIntent);
        window.removeEventListener('pointerdown', onIntent);
        window.removeEventListener('keydown', onKey);
        window.removeEventListener('pageshow', onPageShow);
        if (originalPadding) root.style.setProperty('scroll-padding-top', originalPadding, originalPriority);
        else root.style.removeProperty('scroll-padding-top');
    };
}
