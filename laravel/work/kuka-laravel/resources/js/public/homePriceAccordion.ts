export function initialiseHomePriceAccordion(): void {
    const grid = document.querySelector<HTMLElement>('[data-home-price-accordion]');
    if (!grid) return;

    const cards = Array.from(grid.querySelectorAll<HTMLElement>('[data-home-price-card]'));
    for (const card of cards) {
        const toggle = card.querySelector<HTMLButtonElement>('.home-visual-price-card__toggle');
        if (!toggle) continue;

        toggle.addEventListener('click', () => {
            const shouldOpen = card.dataset.open !== 'true';
            for (const item of cards) {
                item.dataset.open = String(item === card && shouldOpen);
                item.querySelector<HTMLButtonElement>('.home-visual-price-card__toggle')
                    ?.setAttribute('aria-expanded', item.dataset.open);
            }
        });
    }
    grid.dataset.accordionReady = 'true';
}
