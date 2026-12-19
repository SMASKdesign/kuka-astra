import { FormEvent, useCallback, useEffect, useRef, useState } from 'react';
import { Notice, NoticeInput, createNotice, deleteNotice, errorMessage, fetchNotices, publishNotice, updateNotice } from '../api';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { EmptyState } from '../components/EmptyState';
import { PageHeader } from '../components/PageHeader';
import { Pagination } from '../components/Pagination';
import { StatusMessage, initialSubmitState } from '../components/StatusMessage';
import { type MessageKey, useI18n } from '../i18n';

type Category = { code: string; label: string };

/** 状態コード → 辞書のキー。表示名そのものは locales/areas/content.ts の notices.status.* にある。 */
const STATUS_KEYS: Record<Notice['status'], MessageKey> = {
    draft: 'notices.status.draft', scheduled: 'notices.status.scheduled', published: 'notices.status.published',
};

const emptyInput: NoticeInput = {
    title: '', slug: '', category_code: 'other', excerpt: '', body: '',
    is_important: false, is_indexable: true, status: 'draft', publish_at: null,
};

/** datetime-local 用に "2026-08-26T10:00" 形式へ */
function toLocalInput(value: string | null): string {
    if (value === null) return '';
    const date = new Date(value);

    return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
}

export function NoticesPage() {
    const { t, st, intlLocale } = useI18n();
    const [rows, setRows] = useState<Notice[]>([]);
    const [categories, setCategories] = useState<Category[]>([]);
    const [counts, setCounts] = useState<Record<string, number>>({});
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [page, setPage] = useState(1);
    const [status, setStatus] = useState('');
    const [editing, setEditing] = useState<Notice | null>(null);
    const [input, setInput] = useState<NoticeInput>(emptyInput);
    const [state, setState] = useState(initialSubmitState);
    const [removing, setRemoving] = useState<Notice | null>(null);
    const [loading, setLoading] = useState(true);
    const [mutating, setMutating] = useState(false);
    const mutationPending = useRef(false);
    const editingId = useRef<number | null>(null);

    const load = useCallback(async () => {
        setLoading(true);
        try {
            const result = await fetchNotices({ page, status: status || undefined });
            setRows(result.data);
            setCategories((result.meta.categories as Category[] | undefined) ?? []);
            setCounts((result.meta.counts as Record<string, number> | undefined) ?? {});
            setMeta({ current_page: result.meta.current_page, last_page: result.meta.last_page, total: result.meta.total });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('notices.loadFailed')), success: '' });
        } finally {
            setLoading(false);
        }
    }, [page, status]);

    useEffect(() => {
        void load();
    }, [load]);

    function startCreate() {
        editingId.current = null;
        setEditing(null);
        setInput(emptyInput);
        setState(initialSubmitState);
    }

    function startEdit(notice: Notice) {
        editingId.current = notice.id;
        setEditing(notice);
        setInput({
            title: notice.title, slug: notice.slug, category_code: notice.category_code, excerpt: notice.excerpt,
            body: notice.body.join('\n\n'), is_important: notice.is_important, is_indexable: notice.is_indexable,
            status: notice.status, publish_at: notice.publish_at,
        });
        setState(initialSubmitState);
    }

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (mutationPending.current) return;
        mutationPending.current = true;
        setMutating(true);
        setState({ busy: true, error: '', success: '' });
        try {
            if (editing === null) await createNotice(input);
            else await updateNotice(editing.id, input);
            await load();
            startCreate();
            setState({ busy: false, error: '', success: editing === null ? t('notices.created') : t('notices.updated') });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('notices.saveFailed')), success: '' });
        } finally {
            mutationPending.current = false;
            setMutating(false);
        }
    }

    async function runPublish(notice: Notice) {
        if (mutationPending.current) return;
        mutationPending.current = true;
        setMutating(true);
        try {
            const published = await publishNotice(notice.id);
            // 一覧の再取得が失敗しても、再編集で古いdraftを復活させない。
            setRows((current) => current.map((row) => row.id === published.id ? published : row));
            if (editingId.current === notice.id) {
                // 未保存の原稿は維持し、公開で確定した項目だけ同期する。
                setInput((current) => ({ ...current, status: published.status, publish_at: published.publish_at }));
                setEditing((current) => current?.id === notice.id
                    ? { ...current, status: published.status, publish_at: published.publish_at } : current);
            }
            await load();
            setState({ busy: false, error: '', success: t('notices.published', { title: notice.title }) });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('notices.publishFailed')), success: '' });
        } finally {
            mutationPending.current = false;
            setMutating(false);
        }
    }

    async function confirmRemove() {
        if (removing === null) return;
        try {
            await deleteNotice(removing.id);
            setRemoving(null);
            await load();
            setState({ busy: false, error: '', success: t('notices.deleted') });
        } catch (caught) {
            setRemoving(null);
            setState({ busy: false, error: errorMessage(caught, t('notices.deleteFailed')), success: '' });
        }
    }

    return (
        <>
            <PageHeader
                title={t('nav.news.label')}
                description={t('notices.description')}
                status={<span className="admin-status admin-status--ready">{t('notices.publishedCount', { count: counts.published ?? 0 })}</span>}
            />

            <section className="admin-panel">
                <div className="admin-toolbar">
                    <label>
                        {t('notices.field.status')}
                        <select value={status} onChange={(event) => { setPage(1); setStatus(event.target.value); }}>
                            <option value="">{t('notices.filter.count', { label: t('notices.filter.all'), count: meta.total })}</option>
                            <option value="draft">{t('notices.filter.count', { label: t(STATUS_KEYS.draft), count: counts.draft ?? 0 })}</option>
                            <option value="scheduled">{t('notices.filter.count', { label: t(STATUS_KEYS.scheduled), count: counts.scheduled ?? 0 })}</option>
                            <option value="published">{t('notices.filter.count', { label: t(STATUS_KEYS.published), count: counts.published ?? 0 })}</option>
                        </select>
                    </label>
                    <div className="admin-toolbar__spacer" />
                    <button type="button" disabled={mutating} onClick={startCreate}>{t('notices.new')}</button>
                </div>

                {loading ? <p className="admin-loading" role="status">{t('notices.loading')}</p> : null}
                {!loading && rows.length === 0 ? <EmptyState message={t('notices.empty')} /> : null}

                {rows.length > 0 && (
                    <div className="admin-tableWrap">
                        <table className="admin-table">
                            <thead>
                                <tr>
                                    <th scope="col">{t('notices.field.title')}</th>
                                    <th scope="col">{t('notices.field.category')}</th>
                                    <th scope="col">{t('notices.field.status')}</th>
                                    <th scope="col">{t('notices.field.publishAt')}</th>
                                    <th scope="col"><span className="admin-visuallyHidden">{t('notices.column.actions')}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {rows.map((notice) => (
                                    <tr key={notice.id} className={notice.is_visible ? '' : 'is-muted'}>
                                        <th scope="row">
                                            {notice.is_important ? <span className="admin-status admin-status--pending">{t('notices.important')}</span> : null}
                                            {notice.title}
                                            <span className="admin-table__sub"><code>/{notice.slug}</code></span>
                                        </th>
                                        <td>{st(notice.category_label)}</td>
                                        <td>{t(STATUS_KEYS[notice.status])}</td>
                                        <td className="admin-table__nowrap">
                                            {notice.publish_at === null ? '—' : new Date(notice.publish_at).toLocaleString(intlLocale)}
                                        </td>
                                        <td>
                                            <div className="admin-rowActions">
                                                <button type="button" className="admin-button--link" disabled={mutating} onClick={() => startEdit(notice)}>{t('notices.edit')}</button>
                                                {notice.status !== 'published' ? (
                                                    <button type="button" className="admin-button--link" disabled={mutating} onClick={() => void runPublish(notice)}>{t('notices.publish')}</button>
                                                ) : null}
                                                <button type="button" className="admin-button--link is-danger" onClick={() => setRemoving(notice)}>{t('notices.delete')}</button>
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

            <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>{editing === null ? t('notices.new') : t('notices.editHeading', { title: editing.title })}</h2>
                    <p>{t('notices.formLead')}</p>
                </div>

                <form className="admin-form admin-form--grid" onSubmit={submit}>
                    <label className="is-wide">{t('notices.field.title')}<input type="text" value={input.title} required maxLength={255} onChange={(event) => setInput({ ...input, title: event.target.value })} /></label>
                    <label>
                        {t('notices.field.slug')}
                        <input type="text" value={input.slug} placeholder={t('notices.field.slugPlaceholder')} pattern={'[a-z0-9\\-]*'} onChange={(event) => setInput({ ...input, slug: event.target.value })} />
                    </label>
                    <label>
                        {t('notices.field.category')}
                        <select value={input.category_code} onChange={(event) => setInput({ ...input, category_code: event.target.value })}>
                            {categories.map((category) => <option key={category.code} value={category.code}>{st(category.label)}</option>)}
                        </select>
                    </label>
                    <label className="is-wide">{t('notices.field.excerpt')}<input type="text" value={input.excerpt} maxLength={500} onChange={(event) => setInput({ ...input, excerpt: event.target.value })} /></label>
                    <label className="is-wide">{t('notices.field.body')}<textarea rows={8} value={input.body} onChange={(event) => setInput({ ...input, body: event.target.value })} /></label>
                    <label>
                        {t('notices.field.status')}
                        <select value={input.status} onChange={(event) => setInput({ ...input, status: event.target.value as Notice['status'] })}>
                            <option value="draft">{t(STATUS_KEYS.draft)}</option>
                            <option value="scheduled">{t(STATUS_KEYS.scheduled)}</option>
                            <option value="published">{t('notices.statusOption.published')}</option>
                        </select>
                    </label>
                    <label>
                        {t('notices.field.publishAt')}{input.status === 'scheduled' ? t('notices.field.required') : null}
                        <input
                            type="datetime-local"
                            value={toLocalInput(input.publish_at)}
                            required={input.status === 'scheduled'}
                            onChange={(event) => setInput({ ...input, publish_at: event.target.value === '' ? null : new Date(event.target.value).toISOString() })}
                        />
                    </label>
                    <label className="admin-checkbox">
                        <input type="checkbox" checked={input.is_important} onChange={(event) => setInput({ ...input, is_important: event.target.checked })} />
                        {t('notices.field.important')}
                    </label>
                    <label className="admin-checkbox">
                        <input type="checkbox" checked={input.is_indexable} onChange={(event) => setInput({ ...input, is_indexable: event.target.checked })} />
                        {t('notices.field.indexable')}
                    </label>

                    <StatusMessage state={state} />
                    <div className="admin-actions">
                        {editing !== null ? <button type="button" className="admin-button--secondary" disabled={mutating} onClick={startCreate}>{t('notices.backToNew')}</button> : null}
                        <button type="submit" disabled={state.busy || mutating}>{state.busy ? t('notices.saving') : editing === null ? t('notices.create') : t('notices.update')}</button>
                    </div>
                </form>
            </section>

            <ConfirmDialog
                open={removing !== null}
                title={t('notices.deleteTitle')}
                description={t('notices.deleteDescription', { title: removing?.title ?? '' })}
                confirmLabel={t('notices.deleteConfirm')}
                onCancel={() => setRemoving(null)}
                onConfirm={() => void confirmRemove()}
            />
        </>
    );
}
