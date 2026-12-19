import { useCallback, useEffect, useState } from 'react';
import { AdminSession, fetchSession, logout } from './api';
import { Shell } from './components/Shell';
import { useI18n } from './i18n';
import { ViewId, findView, isVisible, pathForView, viewFromPath } from './navigation';
import { AccountPage } from './pages/AccountPage';
import { AuditPage } from './pages/AuditPage';
import { CalendarPage } from './pages/CalendarPage';
import { InquiriesPage } from './pages/InquiriesPage';
import { MediaPage } from './pages/MediaPage';
import { FaqPage } from './pages/FaqPage';
import { NoticesPage } from './pages/NoticesPage';
import { SettingsPage } from './pages/SettingsPage';
import { UsersPage } from './pages/UsersPage';
import { LoginPage } from './pages/AuthPages';
import { DashboardPage } from './pages/DashboardPage';
import { PendingPage } from './pages/PendingPage';
import { PricingWorkbenchPage } from './pages/PricingWorkbenchPage';
import SignagePage from '../signage';
import { PricingDiagnosticsPage } from './pages/PricingDiagnosticsPage';

function AdminWorkspace({ session }: { session: AdminSession }) {
    const [view, setView] = useState<ViewId>(() => viewFromPath(window.location.pathname));
    const [pricingUnsaved, setPricingUnsaved] = useState(false);
    const { t } = useI18n();

    // 権限が無い画面にURL直打ちで入られたらダッシュボードへ戻す。
    const resolved = (() => {
        const item = findView(view);
        return item !== undefined && isVisible(item, session.permissions) ? view : 'dashboard';
    })();

    useEffect(() => {
        const onPopState = () => {
            if (pricingUnsaved && !window.confirm(t('app.confirmLeavePricing'))) {
                window.history.pushState(null, '', pathForView(view));
                return;
            }
            setView(viewFromPath(window.location.pathname));
        };
        window.addEventListener('popstate', onPopState);

        return () => window.removeEventListener('popstate', onPopState);
    }, [pricingUnsaved, view, t]);

    // 権限が無くて差し戻したときは、URLも実際に表示している画面に合わせる。
    useEffect(() => {
        const expected = pathForView(resolved);
        if (window.location.pathname !== expected) window.history.replaceState(null, '', expected);
    }, [resolved]);

    const navigate = useCallback((next: ViewId) => {
        if (next !== view && pricingUnsaved && !window.confirm(t('app.confirmLeavePricing'))) return;
        setView(next);
        window.history.pushState(null, '', pathForView(next));
        window.scrollTo({ top: 0 });
    }, [pricingUnsaved, view, t]);

    const signOut = useCallback(async () => {
        if (pricingUnsaved && !window.confirm(t('app.confirmLogoutPricing'))) return;
        await logout();
        window.location.assign('/admin/login');
    }, [pricingUnsaved, t]);

    const item = findView(resolved);

    function renderPage() {
        switch (resolved) {
            case 'prices': return <PricingWorkbenchPage session={session} onUnsavedChange={setPricingUnsaved} />;
            case 'signage': return <SignagePage />;
            case 'diagnostics': return <PricingDiagnosticsPage />;
            case 'news': return <NoticesPage />;
            case 'calendar': return <CalendarPage />;
            case 'inquiries': return <InquiriesPage session={session} />;
            case 'documents': return <MediaPage session={session} />;
            case 'faqs': return <FaqPage session={session} />;
            case 'settings': return <SettingsPage />;
            case 'users': return <UsersPage session={session} />;
            case 'audit': return <AuditPage />;
            case 'account': return <AccountPage session={session} />;
            case 'dashboard': return <DashboardPage session={session} onNavigate={navigate} />;
            default: return item !== undefined
                ? <PendingPage item={item} />
                : <DashboardPage session={session} onNavigate={navigate} />;
        }
    }

    return (
        <Shell view={resolved} session={session} onNavigate={navigate} onLogout={signOut}>
            {renderPage()}
        </Shell>
    );
}

function SessionGate() {
    const [session, setSession] = useState<AdminSession | null>(null);
    const [failed, setFailed] = useState(false);
    const { t } = useI18n();

    useEffect(() => {
        let active = true;

        fetchSession()
            .then((data) => {
                if (active) setSession(data);
            })
            .catch(() => {
                if (active) {
                    setFailed(true);
                    window.location.replace('/admin/login');
                }
            });

        return () => {
            active = false;
        };
    }, []);

    if (failed) return <p role="alert">{t('app.sessionFailed')}</p>;
    if (!session) return <p className="admin-loading" role="status">{t('app.sessionChecking')}</p>;

    return <AdminWorkspace session={session} />;
}

export default function AdminApp() {
    const path = window.location.pathname;

    if (path === '/admin/login') return <LoginPage />;

    return <SessionGate />;
}
