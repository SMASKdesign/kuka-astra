import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import '../css/public.css';
import '../css/home-hero.css';
import '../css/home-daily-trend.css';
import '../css/home-prices.css';
import '../css/footer-layout.css';
import '../css/hero-height.css';
import '../css/prices-toolbar.css';
import '../css/subpage-hero-media.css';
import '../css/prices-background.css';
import '../css/subpage-hq-background.css';
import '../css/subpage-reference.css';
import '../css/home-middle.css';
import '../css/home-middle-reference.css';
import '../css/home-middle-frame.css';
import '../css/home-cloth-background.css';
import '../css/home-news-ticker.css';
import '../css/common-cta.css';
import '../css/privacy.css';
import ContactWizard from './public/components/ContactWizard';
import MobileNavigation from './public/components/MobileNavigation';
import NewsExplorer from './public/components/NewsExplorer';
import PriceExplorer from './public/components/PriceExplorer';
import { initialiseFooterAccordion } from './public/footerAccordion';
import { initialiseDeferredFooterBackground } from './public/footerBackground';
import { initialiseHeroViewport } from './public/heroViewport';
import { initialiseHomePriceAnchor } from './public/homePriceAnchor';
import { initialiseHomePriceAccordion } from './public/homePriceAccordion';
import { applyJaTypography } from './public/jaTypography';
import { initialiseProcessPanelMotion } from './public/processPanelMotion';
import { initialisePricePanelMotion } from './public/pricePanelMotion';
import { initialiseHomeNewsTickers } from './public/homeNewsTicker';
import { initialiseLineContact } from './public/lineContact';
import { initialisePrivacyModal } from './public/privacyModal';
import { getPublicPagePayload } from './public/pagePayload';

function mount(selector: string, component: React.ReactNode) {
    const container = document.querySelector<HTMLElement>(selector);
    if (!container) return;
    createRoot(container).render(<StrictMode>{component}</StrictMode>);
}

document.documentElement.dataset.kukaJs = 'enabled';
const payload = getPublicPagePayload();
initialiseFooterAccordion();
initialiseDeferredFooterBackground();
initialiseHeroViewport();
initialiseHomePriceAnchor();
initialiseHomePriceAccordion();
initialiseProcessPanelMotion();
initialisePricePanelMotion();
initialiseHomeNewsTickers();
initialiseLineContact();
initialisePrivacyModal();
mount('[data-mobile-nav-root]', <MobileNavigation payload={payload} />);
mount('[data-price-explorer]', <PriceExplorer prices={payload.prices} locale={payload.locale} />);
mount('[data-news-explorer]', <NewsExplorer news={payload.news} locale={payload.locale} newsUrl={payload.urls.news} />);
mount('[data-contact-wizard]', <ContactWizard contact={payload.contact} urls={payload.urls} locale={payload.locale} sendingEnabled={payload.contactSendingEnabled === true} />);

if (document.body.dataset.page !== 'home' && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    // Start loading before the first paint where possible. Content remains visible if this optional module fails.
    void import('./public/motion')
        .then(({ initialisePublicMotion }) => initialisePublicMotion())
        .catch(() => document.documentElement.removeAttribute('data-hero-motion'));
}

// ルール5（「。」の後で改行）。Reactの描画が終わってから流す。
window.addEventListener('load', applyJaTypography, { once: true });
window.addEventListener('load', () => {
    if (document.querySelector('[data-hero-globe]') && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        // The matching static globe remains visible while this optional animation loads.
        void import('./public/globe').then(({ initialiseHeroGlobe }) => initialiseHeroGlobe()).catch(() => undefined);
    }
}, { once: true });
