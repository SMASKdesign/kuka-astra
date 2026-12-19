import { type ReactNode, useEffect, useRef, useState } from 'react';
import { AdminSession } from '../api';
import { LanguageSwitch, useI18n } from '../i18n';
import { NAVIGATION, ViewId, findView, isVisible } from '../navigation';

type ShellProps = {
    view: ViewId;
    session: AdminSession;
    children: ReactNode;
    onNavigate: (view: ViewId) => void;
    onLogout: () => void;
};

export function Shell({ view, session, children, onNavigate, onLogout }: ShellProps) {
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [mobile, setMobile] = useState(() => window.matchMedia('(max-width: 900px)').matches);
    const sidebar = useRef<HTMLElement>(null);
    const menuButton = useRef<HTMLButtonElement>(null);
    const current = findView(view);
    const { t, st } = useI18n();

    useEffect(() => {
        const query = window.matchMedia('(max-width: 900px)');
        const update = () => {
            setMobile(query.matches);
            setDrawerOpen(false);
        };
        query.addEventListener('change', update);
        return () => query.removeEventListener('change', update);
    }, []);

    useEffect(() => {
        if (!mobile || !drawerOpen) return;
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        const buttons = () => [...(sidebar.current?.querySelectorAll<HTMLButtonElement>('button:not(:disabled)') ?? [])];
        buttons()[0]?.focus();
        const handleKey = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                setDrawerOpen(false);
            }
            if (event.key !== 'Tab') return;
            const items = buttons();
            const first = items[0];
            const last = items.at(-1);
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last?.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first?.focus();
            }
        };
        document.addEventListener('keydown', handleKey);
        return () => {
            document.body.style.overflow = previousOverflow;
            document.removeEventListener('keydown', handleKey);
            if (menuButton.current?.offsetParent !== null) menuButton.current?.focus();
        };
    }, [mobile, drawerOpen]);

    return (
        <div className="admin-app">
            {drawerOpen && (
                <button
                    type="button"
                    className="admin-app__backdrop"
                    aria-label={t('shell.closeMenu')}
                    onClick={() => setDrawerOpen(false)}
                />
            )}

            <aside ref={sidebar} id="admin-sidebar" className={`admin-sidebar${drawerOpen ? ' is-open' : ''}`} aria-label={t('shell.menuLabel')} inert={mobile && !drawerOpen} role={mobile && drawerOpen ? 'dialog' : undefined} aria-modal={mobile && drawerOpen ? true : undefined}>
                <div className="admin-sidebar__brand">
                    <p className="admin-eyebrow admin-eyebrow--onDark">{t('shell.brandCompany')}</p>
                    <strong>{t('shell.brandTitle')}</strong>
                </div>

                <nav className="admin-nav">
                    {NAVIGATION.map((group) => {
                        const items = group.items.filter((item) => isVisible(item, session.permissions));
                        if (items.length === 0) return null;

                        return (
                            <div className="admin-nav__group" key={group.group || 'main'}>
                                {group.key !== undefined ? <p className="admin-nav__groupLabel">{t(`nav.group.${group.key}`)}</p> : null}
                                {items.map((item) => (
                                    <button
                                        type="button"
                                        key={item.id}
                                        className={`admin-nav__item${view === item.id ? ' is-active' : ''}`}
                                        aria-current={view === item.id ? 'page' : undefined}
                                        onClick={() => {
                                            setDrawerOpen(false);
                                            onNavigate(item.id);
                                        }}
                                    >
                                        <span className="admin-nav__mark" aria-hidden="true">{t(`nav.${item.id}.mark`)}</span>
                                        <span className="admin-nav__label">{t(`nav.${item.id}.label`)}</span>
                                        {item.pending !== null ? <span className="admin-nav__pending" aria-label={t('shell.pendingAria')}>{t('shell.pending')}</span> : null}
                                    </button>
                                ))}
                            </div>
                        );
                    })}
                </nav>

                <div className="admin-sidebar__footer">
                    <strong>{st(session.name)}</strong>
                    <span>ID: {session.username}</span>
                    <button type="button" className="admin-button--ghost" onClick={onLogout}>{t('shell.logout')}</button>
                    <div className="admin-sidebar__signature"><img src="/images/brand/smask-logo-white.png" alt="SMASK" width="12500" height="6250" /><small>Developed by SMASK</small></div>
                </div>
            </aside>

            <div className="admin-column" inert={mobile && drawerOpen}>
                <header className="admin-topbar">
                    <div className="admin-topbar__inner">
                        <button
                            ref={menuButton}
                            type="button"
                            className="admin-topbar__menu"
                            aria-label={t('shell.openMenu')}
                            aria-expanded={drawerOpen}
                            aria-controls="admin-sidebar"
                            onClick={() => setDrawerOpen(true)}
                        >
                            <span /><span /><span />
                        </button>
                        <div className="admin-topbar__title">
                            <span>{t('shell.currentScreen')}</span>
                            <h1>{current !== undefined ? t(`nav.${current.id}.label`) : t('shell.brandTitle')}</h1>
                        </div>
                        {/* 表示言語の切り替え。画面ごとの操作ボタン（価格管理・サイト設定）より左に置く。 */}
                        <LanguageSwitch />
                        {view === 'prices' && <div id="admin-price-header-actions" className="admin-topbar__actions" />}
                        {view === 'settings' && <div id="admin-settings-header-actions" className="admin-topbar__actions" />}
                    </div>
                </header>

                <div className="admin-notice">
                    <p className="admin-notice__inner">
                        {t('shell.notice')}
                    </p>
                </div>

                <main className="admin-main">{children}</main>
            </div>
        </div>
    );
}
