import { Fragment, useCallback, useEffect, useState } from 'react';
import { AuditEntry, errorMessage, fetchAuditLogs } from '../api';
import { EmptyState } from '../components/EmptyState';
import { PageHeader } from '../components/PageHeader';
import { Pagination } from '../components/Pagination';
import { useI18n } from '../i18n';

export function AuditPage() {
    const { t, st, intlLocale } = useI18n();
    const [rows, setRows] = useState<AuditEntry[]>([]);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [actions, setActions] = useState<string[]>([]);
    const [action, setAction] = useState('');
    const [keyword, setKeyword] = useState('');
    const [page, setPage] = useState(1);
    const [expanded, setExpanded] = useState<number | null>(null);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(true);

    const load = useCallback(async () => {
        setLoading(true);
        try {
            const result = await fetchAuditLogs({ page, action: action || undefined, q: keyword || undefined });
            setRows(result.data);
            setMeta({ current_page: result.meta.current_page, last_page: result.meta.last_page, total: result.meta.total });
            setActions((result.meta.actions as string[] | undefined) ?? []);
            setError('');
        } catch (caught) {
            setError(errorMessage(caught, t('audit.loadFailed')));
        } finally {
            setLoading(false);
        }
    }, [page, action, keyword]);

    useEffect(() => {
        void load();
    }, [load]);

    return (
        <>
            <PageHeader title={t('nav.audit.label')} description={t('audit.description')} />

            <section className="admin-panel">
                <div className="admin-toolbar">
                    <label>
                        {t('audit.filterAction')}
                        <select value={action} onChange={(event) => { setPage(1); setAction(event.target.value); }}>
                            <option value="">{t('audit.all')}</option>
                            {actions.map((value) => <option key={value} value={value}>{value}</option>)}
                        </select>
                    </label>
                    <label>
                        {t('audit.search')}
                        <input
                            type="search"
                            value={keyword}
                            placeholder={t('audit.searchPlaceholder')}
                            onChange={(event) => { setPage(1); setKeyword(event.target.value); }}
                        />
                    </label>
                </div>

                {error !== '' && <p className="admin-message admin-message--error" role="alert">{error}</p>}
                {loading ? <p className="admin-loading" role="status">{t('audit.loading')}</p> : null}
                {!loading && rows.length === 0 ? <EmptyState message={t('audit.empty')} /> : null}

                {rows.length > 0 && (
                    <div className="admin-tableWrap">
                        <table className="admin-table">
                            <thead>
                                <tr>
                                    <th scope="col">{t('audit.col.datetime')}</th>
                                    <th scope="col">{t('audit.col.action')}</th>
                                    <th scope="col">{t('audit.col.actor')}</th>
                                    <th scope="col">{t('audit.col.subject')}</th>
                                    <th scope="col">IP</th>
                                    <th scope="col"><span className="admin-visuallyHidden">{t('audit.detail')}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((row) => (
                                    <Fragment key={row.id}>
                                        <tr>
                                            <td className="admin-table__nowrap">{row.created_at === null ? '—' : new Date(row.created_at).toLocaleString(intlLocale)}</td>
                                            <td><code>{row.action}</code></td>
                                            <td>{st(row.actor)}</td>
                                            <td>{row.subject_type === null ? '—' : `${row.subject_type} #${row.subject_id ?? ''}`}</td>
                                            <td>{row.ip_address ?? '—'}</td>
                                            <td>
                                                <button
                                                    type="button"
                                                    className="admin-button--link"
                                                    aria-expanded={expanded === row.id}
                                                    onClick={() => setExpanded(expanded === row.id ? null : row.id)}
                                                >
                                                    {expanded === row.id ? t('common.close') : t('audit.detail')}
                                                </button>
                                            </td>
                                        </tr>
                                        {expanded === row.id && (
                                            <tr className="admin-table__detailRow">
                                                <td colSpan={6}>
                                                    <div className="admin-diff">
                                                        <div>
                                                            <h3>{t('audit.before')}</h3>
                                                            <pre>{row.before === null ? '—' : JSON.stringify(row.before, null, 2)}</pre>
                                                        </div>
                                                        <div>
                                                            <h3>{t('audit.after')}</h3>
                                                            <pre>{row.after === null ? '—' : JSON.stringify(row.after, null, 2)}</pre>
                                                        </div>
                                                        <div>
                                                            <h3>{t('audit.metadata')}</h3>
                                                            <pre>{row.metadata === null ? '—' : JSON.stringify(row.metadata, null, 2)}</pre>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        )}
                                    </Fragment>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <Pagination page={meta.current_page} lastPage={meta.last_page} total={meta.total} onChange={setPage} />
            </section>
        </>
    );
}
