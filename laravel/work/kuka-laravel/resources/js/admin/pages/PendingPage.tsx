import { PageHeader } from '../components/PageHeader';
import { useI18n } from '../i18n';
import type { NavigationItem } from '../navigation';

/** APIとテーブルがまだ無い機能の枠。実装が済んだ画面と取り違えないよう、何が足りないかを明示する。 */
export function PendingPage({ item }: { item: NavigationItem }) {
    const { t } = useI18n();
    const pending = item.pending;

    return (
        <>
            <PageHeader
                title={t(`nav.${item.id}.label`)}
                description={t(`nav.${item.id}.description`)}
                status={<span className="admin-status admin-status--pending">{t('shell.pending')}</span>}
            />
            <section className="admin-panel admin-panel--pending">
                <div className="admin-panel__heading">
                    <h2>{t('pending.title')}</h2>
                    <p>{t('pending.lead')}</p>
                </div>
                {pending !== null && (
                    <div className="admin-pending">
                        <div>
                            <h3>{t('pending.requiredApi')}</h3>
                            <ul className="admin-chipList admin-chipList--stack">
                                {pending.api.map((endpoint) => <li key={endpoint}><code>{endpoint}</code></li>)}
                            </ul>
                        </div>
                        {pending.tables.length > 0 && (
                            <div>
                                <h3>{t('pending.requiredTables')}</h3>
                                <ul className="admin-chipList admin-chipList--stack">
                                    {pending.tables.map((table) => <li key={table}><code>{table}</code></li>)}
                                </ul>
                            </div>
                        )}
                    </div>
                )}
                {item.permission !== undefined && (
                    <p className="admin-panel__foot">
                        {t('pending.permissionNoteBefore')}<code>{item.permission}</code>{t('pending.permissionNoteAfter')}
                    </p>
                )}
            </section>
        </>
    );
}
