/** Keep the next section below the first screen without clipping the copy. */
export function initialiseHeroViewport(): () => void {
    const hero = document.querySelector<HTMLElement>('.home-visual-hero, .prices-intro, .page-hero');
    const header = document.querySelector<HTMLElement>('.site-header');
    if (!hero || !header) return () => undefined;
    const homeHero = document.querySelector<HTMLElement>('.home-visual-hero');
    const fixedMenu = document.querySelector<HTMLElement>('.sp-fixed-cta');
    const root = document.documentElement;
    const update = () => {
        const headerHeight = header.getBoundingClientRect().height;
        const fixedMenuHeight = fixedMenu?.getBoundingClientRect().height ?? 0;
        root.style.setProperty('--public-header-height', `${headerHeight}px`);
        root.style.setProperty('--public-fixed-menu-height', `${fixedMenuHeight}px`);
        // Only the home globe needs the original photo's shared layer dimensions.
        if (homeHero) {
            const rect = homeHero.getBoundingClientRect();
            const scale = Math.min(rect.width / 1672, rect.height / 941);
            homeHero.style.setProperty('--hero-media-width', `${1672 * scale}px`);
            homeHero.style.setProperty('--hero-media-height', `${941 * scale}px`);
        }
    };
    const observer = new ResizeObserver(update);
    observer.observe(header);
    observer.observe(hero);
    if (fixedMenu) observer.observe(fixedMenu);
    window.addEventListener('resize', update);
    window.visualViewport?.addEventListener('resize', update);
    update();
    return () => {
        observer.disconnect();
        window.removeEventListener('resize', update);
        window.visualViewport?.removeEventListener('resize', update);
    };
}
