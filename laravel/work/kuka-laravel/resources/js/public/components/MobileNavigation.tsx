import { useEffect, useRef, useState } from 'react';
import type { PublicPagePayload } from '../types';

export default function MobileNavigation({ payload }: { payload: PublicPagePayload }) {
    const { site, languageOptions } = payload;
    const showLanguageSwitch = payload.showLanguageSwitch ?? true;
    const activePageKey = payload.pageKey === 'news_show' ? 'news' : payload.pageKey;
    const homeNav = site.navigation.find((item) => item.page_key === 'home');
    const homeHref = homeNav?.href ?? (payload.locale === 'ja' ? '/' : `/${payload.locale}`);
    const [open, setOpen] = useState(false);
    const toggleRef = useRef<HTMLButtonElement>(null);
    const panelRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) return;
        const previousOverflow = document.body.style.overflow;
        document.body.classList.add('is-nav-open');
        panelRef.current?.querySelector<HTMLElement>('button, a')?.focus();

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') { event.preventDefault(); setOpen(false); return; }
            if (event.key !== 'Tab' || !panelRef.current) return;
            const focusable = Array.from(panelRef.current.querySelectorAll<HTMLElement>('button:not([disabled]), a[href]'));
            const first = focusable[0];
            const last = focusable.at(-1);
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
        };
        document.addEventListener('keydown', handleKeyDown);
        return () => {
            document.removeEventListener('keydown', handleKeyDown);
            document.body.classList.remove('is-nav-open');
            document.body.style.overflow = previousOverflow;
            toggleRef.current?.focus();
        };
    }, [open]);

    return (
        <>
            <button ref={toggleRef} className="mobile-nav-toggle" type="button" aria-expanded={open} aria-controls="mobile-nav-panel" aria-label={site.ui.mobile.open} onClick={() => setOpen(true)}><span className="mobile-nav-toggle__icon" aria-hidden="true"><span /><span /><span /></span></button>
            {open ? (
                <div ref={panelRef} id="mobile-nav-panel" className="mobile-nav-panel" role="dialog" aria-modal="true" aria-label={site.ui.mobile.dialog}>
                    <div className="mobile-nav-panel__head"><a className="mobile-nav-panel__brand" href={homeHref} aria-label={`${site.brand.name} ${homeNav?.label ?? ''}`}><img src="/images/brand/kuka-footer-logo.webp" alt="" width={834} height={978} /></a><button className="mobile-nav-close" type="button" aria-label={site.ui.mobile.close} onClick={() => setOpen(false)}>×</button></div>
                    <nav aria-label={site.ui.mobile.navigation}>{site.navigation.map((item) => <a key={item.href} href={item.href} aria-current={item.page_key === activePageKey ? 'page' : undefined} onClick={() => setOpen(false)}>{item.header_label ?? item.label}</a>)}</nav>
                    <div>
                        {/* 言語切替。config の language_switch で出し分ける（2026-09-05 代表指示で非表示）。
                            隠すのは入口だけで、/en/ などのページと hreflang はそのまま残る。 */}
                        {showLanguageSwitch && languageOptions.length > 1 ? (<>
                        <p className="mobile-nav-panel__language-title">{site.ui.language_navigation}</p>
                        <nav className="mobile-language-nav" aria-label={site.ui.language_navigation}>
                            {[...languageOptions].sort((a, b) => ['ja', 'en', 'zh', 'ko'].indexOf(a.locale) - ['ja', 'en', 'zh', 'ko'].indexOf(b.locale)).map((option) => option.available && option.href ? (
                                <a key={option.locale} href={option.href} hrefLang={option.locale === 'zh' ? 'zh-CN' : option.locale} lang={option.locale === 'zh' ? 'zh-CN' : option.locale} aria-current={option.is_current ? 'page' : undefined}>
                                    <strong>{option.locale === 'zh' ? '中文' : option.label}</strong>
                                </a>
                            ) : (
                                <span key={option.locale} aria-disabled="true"><strong>{option.locale === 'zh' ? '中文' : option.label}</strong><small>{site.ui.translation_unavailable}</small></span>
                            ))}
                        </nav>
                        </>) : null}
                        {site.meta.notice ? <p className="mobile-nav-panel__notice">{site.meta.notice}</p> : null}
                    </div>
                </div>
            ) : null}
        </>
    );
}
