import { useEffect, useState } from 'react';
import { errorMessage } from '../api';
import { PageHeader } from '../components/PageHeader';
import { type Translate, useI18n } from '../i18n';
import { fetchPricingDiagnostics, PricingDiagnostic } from '../pricingApi';

const dateLabel = (value: string | null, t: Translate, intlLocale: string) => value
    ? new Date(value.endsWith('Z') ? value : `${value.replace(' ', 'T')}Z`).toLocaleString(intlLocale, {
        timeZone: 'Asia/Tokyo', year: 'numeric', month: 'numeric', day: 'numeric', hour: '2-digit', minute: '2-digit',
    }) : t('diagnostics.noRecord');

export function PricingDiagnosticsPage() {
    const { t, intlLocale } = useI18n();
    const [rows, setRows] = useState<PricingDiagnostic[] | null>(null);
    const [error, setError] = useState('');

    useEffect(() => {
        let active = true;
        fetchPricingDiagnostics().then((data) => { if (active) setRows(data); })
            .catch((caught) => { if (active) setError(errorMessage(caught, t('diagnostics.loadError'))); });
        return () => { active = false; };
    }, []);

    return <>
        <PageHeader title={t('nav.diagnostics.label')} description={t('diagnostics.description')} />
        {error && <p className="admin-message admin-message--error" role="alert">{error}</p>}
        {!rows && !error ? <p role="status">{t('diagnostics.loading')}</p> : null}
        {rows && <div className="admin-diagnostics">
            {rows.map((row) => <section key={row.metal} className="admin-panel">
                <div className="admin-panel__heading"><h2>{row.metal}</h2><span className="admin-status">{row.has_error ? t('diagnostics.needsCheck') : row.slot_status ?? t('diagnostics.noSlot')}</span></div>
                <dl className="admin-diagnostics__facts">
                    <div><dt>{t('diagnostics.source')}</dt><dd>{row.source}</dd></div>
                    <div><dt>{t('diagnostics.lastPrice')}</dt><dd>{row.price === null ? t('diagnostics.noRecord') : t('diagnostics.priceValue', { price: Number(row.price).toLocaleString(intlLocale) })}</dd></div>
                    <div><dt>{t('diagnostics.lastFetched')}</dt><dd>{dateLabel(row.fetched_at, t, intlLocale)}</dd></div>
                    <div><dt>{t('diagnostics.sourcePublished')}</dt><dd>{dateLabel(row.source_published_at, t, intlLocale)}</dd></div>
                    <div><dt>{t('diagnostics.fetchResult')}</dt><dd>{row.fetch_status}</dd></div>
                    <div><dt>{t('diagnostics.twoReadMatch')}</dt><dd>{row.two_read_match ? t('diagnostics.confirmed') : t('diagnostics.unconfirmed')}</dd></div>
                </dl>
                {row.has_error ? <p className="admin-message admin-message--error">{t('diagnostics.errorNote')}</p> : null}
                <details><summary>{t('diagnostics.technical')}</summary>
                    <dl className="admin-diagnostics__facts">
                        <div><dt>{t('diagnostics.slot')}</dt><dd>{row.slot_key ?? t('diagnostics.noRecord')}</dd></div>
                        <div><dt>{t('diagnostics.slotStatus')}</dt><dd>{row.slot_status ?? t('diagnostics.noRecord')}</dd></div>
                        <div><dt>{t('diagnostics.attempts')}</dt><dd>{row.slot_attempts ?? 0}</dd></div>
                        <div><dt>{t('diagnostics.readCount')}</dt><dd>{row.read_count}</dd></div>
                        <div><dt>{t('diagnostics.lastAttempt')}</dt><dd>{dateLabel(row.slot_last_attempt_at, t, intlLocale)}</dd></div>
                        <div><dt>{t('diagnostics.fetchLoggedAt')}</dt><dd>{dateLabel(row.fetch_logged_at, t, intlLocale)}</dd></div>
                    </dl>
                    <p className="admin-panel__foot">{t('diagnostics.foot')}</p>
                </details>
            </section>)}
        </div>}
    </>;
}
