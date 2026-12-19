import { useCallback, useEffect, useRef, useState } from 'react';
import { AdminSession, Inquiry, deleteInquiry, errorMessage, fetchInquiries, updateInquiry } from '../api';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { EmptyState } from '../components/EmptyState';
import { PageHeader } from '../components/PageHeader';
import { Pagination } from '../components/Pagination';
import { StatusMessage, initialSubmitState } from '../components/StatusMessage';
import { type MessageKey, useI18n } from '../i18n';

/** 対応状況コード → 辞書のキー。表示名は locales の inquiries.status.* にある。 */
const STATUS_KEYS: Record<Inquiry['status'], MessageKey> = { unread: 'inquiries.status.unread', read: 'inquiries.status.read', handled: 'inquiries.status.handled' };
/** 公開サイトのどの言語から届いたか。返信を何語で書くかの判断に使う。 */
const LOCALE_KEYS: Record<string, MessageKey> = { ja: 'inquiries.locale.ja', en: 'inquiries.locale.en', zh: 'inquiries.locale.zh', ko: 'inquiries.locale.ko' };

export function InquiriesPage({ session }: { session: AdminSession }) {
    const { t, st, intlLocale } = useI18n();
    const [rows, setRows] = useState<Inquiry[]>([]);
    const [counts, setCounts] = useState<Record<string, number>>({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [page, setPage] = useState(1);
    const [status, setStatus] = useState('');
    const [keyword, setKeyword] = useState('');
    const [selected, setSelected] = useState<Inquiry | null>(null);
    const [note, setNote] = useState('');
    const [state, setState] = useState(initialSubmitState);
    const [removing, setRemoving] = useState<Inquiry | null>(null);
    const [loading, setLoading] = useState(true);
    // 閲覧を切り替えるたびに世代を変える。A→B→Aでも古い応答を採用しない。
    const editorGeneration = useRef(0);
    const saveSequence = useRef(0);

    const canManage = session.permissions.includes('inquiries.manage');

    const load = useCallback(async (reportError = true) => {
        setLoading(true);
        try {
            const result = await fetchInquiries({ page, status: status || undefined, q: keyword || undefined });
            setRows(result.data);
            setCounts((result.meta.counts as Record<string, number> | undefined) ?? {});
            setMeta({ current_page: result.meta.current_page, last_page: result.meta.last_page, total: result.meta.total });
        } catch (caught) {
            if (reportError) setState({ busy: false, error: errorMessage(caught, t('inquiries.loadFailed')), success: '' });
        } finally {
            setLoading(false);
        }
        // t は依存に入れない。入れると表示言語を切り替えるたびに一覧を取り直してしまう。
    }, [page, status, keyword]);

    useEffect(() => {
        void load();
    }, [load]);

    function open(inquiry: Inquiry) {
        editorGeneration.current++;
        setSelected(inquiry);
        setNote(inquiry.admin_note);
        setState(initialSubmitState);
    }

    async function save(next: Inquiry['status']) {
        if (selected === null) return;
        const generation = editorGeneration.current;
        const sequence = ++saveSequence.current;
        const isCurrent = () => generation === editorGeneration.current && sequence === saveSequence.current;
        setState({ busy: true, error: '', success: '' });
        try {
            const updated = await updateInquiry(selected.id, { status: next, admin_note: note });
            if (isCurrent()) setSelected(updated);
            await load(false);
            if (isCurrent()) setState({ busy: false, error: '', success: t('inquiries.statusUpdated') });
        } catch (caught) {
            if (isCurrent()) setState({ busy: false, error: errorMessage(caught, t('inquiries.updateFailed')), success: '' });
        }
    }

    async function confirmRemove() {
        if (removing === null) return;
        try {
            await deleteInquiry(removing.id);
            if (selected?.id === removing.id) {
                editorGeneration.current++;
                setSelected(null);
            }
            setRemoving(null);
            await load();
            setState({ busy: false, error: '', success: t('inquiries.deleted') });
        } catch (caught) {
            setRemoving(null);
            setState({ busy: false, error: errorMessage(caught, t('inquiries.deleteFailed')), success: '' });
        }
    }

    return (
        <>
            <PageHeader
                title={t('nav.inquiries.label')}
                description={t('inquiries.description')}
                status={<span className={`admin-status ${counts.unread ? 'admin-status--pending' : 'admin-status--ready'}`}>{t('inquiries.unreadBadge', { count: counts.unread ?? 0 })}</span>}
            />

            <section className="admin-panel">
                <div className="admin-toolbar">
                    <label>
                        {t('inquiries.filter.status')}
                        <select value={status} onChange={(event) => { setPage(1); setStatus(event.target.value); }}>
                            <option value="">{t('inquiries.filter.all', { count: meta.total })}</option>
                            <option value="unread">{t('inquiries.filter.statusCount', { status: t(STATUS_KEYS.unread), count: counts.unread ?? 0 })}</option>
                            <option value="read">{t('inquiries.filter.statusCount', { status: t(STATUS_KEYS.read), count: counts.read ?? 0 })}</option>
                            <option value="handled">{t('inquiries.filter.statusCount', { status: t(STATUS_KEYS.handled), count: counts.handled ?? 0 })}</option>
                        </select>
                    </label>
                    <label>
                        {t('inquiries.search')}
                        <input type="search" value={keyword} placeholder={t('inquiries.searchPlaceholder')} onChange={(event) => { setPage(1); setKeyword(event.target.value); }} />
                    </label>
                </div>

                {loading ? <p className="admin-loading" role="status">{t('inquiries.loading')}</p> : null}
                {!loading && rows.length === 0 ? (
                    <EmptyState message={t('inquiries.empty')} />
                ) : null}

                {rows.length > 0 && (
                    <div className="admin-tableWrap">
                        <table className="admin-table">
                            <thead>
                                <tr>
                                    <th scope="col">{t('inquiries.field.receivedAt')}</th>
                                    <th scope="col">{t('inquiries.field.name')}</th>
                                    <th scope="col">{t('inquiries.field.customerType')}</th>
                                    <th scope="col">{t('inquiries.field.category')}</th>
                                    <th scope="col">{t('inquiries.field.status')}</th>
                                    <th scope="col"><span className="admin-visuallyHidden">{t('inquiries.field.actions')}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((inquiry) => (
                                    <tr key={inquiry.id} className={inquiry.status === 'handled' ? 'is-muted' : ''}>
                                        <td className="admin-table__nowrap">
                                            {inquiry.created_at === null ? '—' : new Date(inquiry.created_at).toLocaleString(intlLocale)}
                                        </td>
                                        <th scope="row">
                                            {inquiry.name}
                                            {inquiry.company !== null && inquiry.company !== '' && <span className="admin-table__sub">{inquiry.company}</span>}
                                        </th>
                                        <td>{st(inquiry.customer_type)}</td>
                                        <td>{inquiry.category === null || inquiry.category === undefined ? '—' : st(inquiry.category)}</td>
                                        <td>
                                            <span className={`admin-status ${inquiry.status === 'unread' ? 'admin-status--pending' : 'admin-status--ready'}`}>
                                                {t(STATUS_KEYS[inquiry.status])}
                                            </span>
                                        </td>
                                        <td>
                                            <div className="admin-rowActions admin-inquiryActions">
                                                <button type="button" className="admin-button--secondary admin-inquiryActions__detail" onClick={() => open(inquiry)}>{t('inquiries.detail')}</button>
                                                {canManage ? <button type="button" className="admin-button--link is-danger" onClick={() => setRemoving(inquiry)}>{t('inquiries.delete')}</button> : null}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <Pagination page={meta.current_page} lastPage={meta.last_page} total={meta.total} onChange={setPage} />
            </section>

            {selected !== null && (
                <section className="admin-panel">
                    <div className="admin-panel__heading">
                        <h2>{t('inquiries.detailTitle', { name: selected.name })}</h2>
                        <p>{t('inquiries.receivedAt', { datetime: selected.created_at === null ? '' : new Date(selected.created_at).toLocaleString(intlLocale) })}</p>
                    </div>

                    <dl className="admin-definition">
                        <dt>{t('inquiries.field.customerType')}</dt><dd>{st(selected.customer_type)}</dd>
                        <dt>{t('inquiries.field.locale')}</dt><dd>{LOCALE_KEYS[selected.locale] === undefined ? selected.locale : t(LOCALE_KEYS[selected.locale])}</dd>
                        <dt>{t('inquiries.field.category')}</dt><dd>{selected.category === null || selected.category === undefined ? '—' : st(selected.category)}</dd>
                        <dt>{t('inquiries.field.company')}</dt><dd>{selected.company === null || selected.company === '' ? '—' : selected.company}</dd>
                        <dt>{t('inquiries.field.email')}</dt><dd><a href={`mailto:${selected.email}`}>{selected.email}</a></dd>
                        <dt>{t('inquiries.field.phone')}</dt><dd>{selected.phone === null || selected.phone === '' ? '—' : selected.phone}</dd>
                        <dt>{t('inquiries.field.message')}</dt><dd><p className="admin-longText">{selected.message}</p></dd>
                    </dl>

                    {canManage ? (
                        <div className="admin-form admin-form--compact">
                            <label>{t('inquiries.adminNote')}<textarea rows={3} value={note} onChange={(event) => setNote(event.target.value)} /></label>
                            <StatusMessage state={state} />
                            <div className="admin-actions">
                                <button type="button" className="admin-button--secondary" disabled={state.busy} onClick={() => void save('read')}>{t('inquiries.markRead')}</button>
                                <button type="button" disabled={state.busy} onClick={() => void save('handled')}>{t('inquiries.markHandled')}</button>
                            </div>
                        </div>
                    ) : (
                        <p className="admin-panel__foot">{t('inquiries.needPermissionBefore')}<code>inquiries.manage</code>{t('inquiries.needPermissionAfter')}</p>
                    )}
                </section>
            )}

            <ConfirmDialog
                open={removing !== null}
                title={t('inquiries.deleteConfirmTitle')}
                description={t('inquiries.deleteConfirmDescription')}
                confirmLabel={t('inquiries.deleteConfirmLabel')}
                onCancel={() => setRemoving(null)}
                onConfirm={() => void confirmRemove()}
            />
        </>
    );
}
