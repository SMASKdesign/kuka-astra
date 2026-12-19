/** Measure only background coordinates; never set content sizes or scroll position. */
export function initialiseHomeClothBackground() {
    const wrapper = document.querySelector<HTMLElement>('.home-cloth-background');
    const hero = wrapper?.querySelector<HTMLElement>('.home-visual-hero');
    if (!wrapper || !hero) return () => undefined;
    const update = () => {
        const box = wrapper.getBoundingClientRect();
        const heroBox = hero.getBoundingClientRect();
        wrapper.style.setProperty('--cloth-hero-end', `${heroBox.bottom - box.top}px`);
        wrapper.style.setProperty('--cloth-photo-width', hero.style.getPropertyValue('--hero-media-width') || '100%');
        wrapper.style.setProperty('--cloth-image-end', `${box.width * 2 * (window.matchMedia('(max-width: 768px)').matches ? 1.8 : 1)}px`);

    };
    const observer = new ResizeObserver(update);
    observer.observe(wrapper);
    observer.observe(hero);



    window.addEventListener('resize', update);
    update();
    return () => { observer.disconnect(); window.removeEventListener('resize', update); };
}
