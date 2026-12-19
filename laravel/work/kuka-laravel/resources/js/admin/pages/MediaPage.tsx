import { ChangeEvent, useCallback, useEffect, useState } from 'react';
import { AdminSession, MediaAsset, deleteMedia, errorMessage, fetchMedia, updateMedia, uploadMedia } from '../api';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { EmptyState } from '../components/EmptyState';
import { PageHeader } from '../components/PageHeader';
import { Pagination } from '../components/Pagination';
import { StatusMessage, initialSubmitState } from '../components/StatusMessage';
import { DocumentManagementPanel } from '../components/DocumentManagementPanel';
import { useI18n } from '../i18n';

function formatSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;

    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

export function MediaPage({ session }: { session: AdminSession }) {
    const { t } = useI18n();
    const [activeSection, setActiveSection] = useState<'documents' | 'library'>('documents');
    const [rows, setRows] = useState<MediaAsset[]>([]);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 });
    const [maxKilobytes, setMaxKilobytes] = useState(10240);
    const [storageLinked, setStorageLinked] = useState(true);
    const [page, setPage] = useState(1);
    const [keyword, setKeyword] = useState('');
    const [editing, setEditing] = useState<MediaAsset | null>(null);
    const [form, setForm] = useState({ title: '', alt: '' });
    const [state, setState] = useState(initialSubmitState);
    const [removing, setRemoving] = useState<MediaAsset | null>(null);
    const [loading, setLoading] = useState(true);

    const load = useCallback(async () => {
        setLoading(true);
        try {
            const result = await fetchMedia({ page, q: keyword || undefined });
            setRows(result.data);
            setMeta({ current_page: result.meta.current_page, last_page: result.meta.last_page, total: result.meta.total });
            setMaxKilobytes((result.meta.max_kilobytes as number | undefined) ?? 10240);
            setStorageLinked((result.meta.storage_linked as boolean | undefined) ?? true);
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('documents.library.loadFailed')), success: '' });
        } finally {
            setLoading(false);
        }
        // t は依存に入れない。入れると表示言語を切り替えるたびに一覧を取り直してしまう。
    }, [page, keyword]);

    useEffect(() => {
        void load();
    }, [load]);

    async function onUpload(event: ChangeEvent<HTMLInputElement>) {
        const files = event.target.files;
        if (files === null || files.length === 0) return;
        setState({ busy: true, error: '', success: '' });
        try {
            const created = await uploadMedia(files);
            event.target.value = '';
            await load();
            setState({ busy: false, error: '', success: t('documents.library.uploaded', { count: created.length }) });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('documents.library.uploadFailed')), success: '' });
        }
    }

    async function saveMeta() {
        if (editing === null) return;
        setState({ busy: true, error: '', success: '' });
        try {
            await updateMedia(editing.id, form);
            setEditing(null);
            await load();
            setState({ busy: false, error: '', success: t('documents.library.metaSaved') });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('documents.library.updateFailed')), success: '' });
        }
    }

    async function confirmRemove() {
        if (removing === null) return;
        try {
            await deleteMedia(removing.id);
            setRemoving(null);
            await load();
            setState({ busy: false, error: '', success: t('documents.library.deleted') });
        } catch (caught) {
            setRemoving(null);
            setState({ busy: false, error: errorMessage(caught, t('documents.library.deleteFailed')), success: '' });
        }
    }

    return (
        <>
            <PageHeader title={t('nav.documents.label')} description={t('documents.description')} />

            <div className="admin-sectionTabs" role="tablist" aria-label={t('documents.tabsAria')}>
                <button type="button" role="tab" aria-selected={activeSection === 'documents'} aria-controls="admin-documents-panel" className={activeSection === 'documents' ? 'is-active' : ''} onClick={() => setActiveSection('documents')}>{t('nav.documents.label')}</button>
                <button type="button" role="tab" aria-selected={activeSection === 'library'} aria-controls="admin-media-library-panel" className={activeSection === 'library' ? 'is-active' : ''} onClick={() => setActiveSection('library')}>{t('documents.library.title')}</button>
            </div>

            {activeSection === 'documents' ? (
                <div id="admin-documents-panel" role="tabpanel">
                    <DocumentManagementPanel />
                </div>
            ) : (
                <div id="admin-media-library-panel" role="tabpanel">
                    {!storageLinked && session.roles.includes('system_admin') && (
                        <section className="admin-panel admin-technicalNotice">
                            <strong>{t('documents.library.smaskNoticeTitle')}</strong>
                            <p>{t('documents.library.storageNotLinked')}</p>
                        </section>
                    )}

                    <section className="admin-panel">
                <div className="admin-toolbar">
                    <label className="admin-upload">
                        {t('documents.library.addFiles')}
                        <input type="file" multiple accept="image/jpeg,image/png,image/webp,application/pdf" disabled={state.busy} onChange={(event) => void onUpload(event)} />
                    </label>
                    <label>
                        {t('documents.library.search')}
                        <input type="search" value={keyword} placeholder={t('documents.library.searchPlaceholder')} onChange={(event) => { setPage(1); setKeyword(event.target.value); }} />
                    </label>
                </div>
                <div className="admin-panel__heading"><h2>{t('documents.library.title')}</h2><p>{t('documents.library.lead')}</p></div>
                <p className="admin-panel__foot">{t('documents.library.uploadHint', { size: Math.round(maxKilobytes / 1024) })}</p>
                <StatusMessage state={state} />
                    </section>

                    <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>{t('documents.library.listTitle')}</h2>
                    <p>{t('documents.library.count', { count: meta.total })}</p>
                </div>

                {loading ? <p className="admin-loading" role="status">{t('documents.loading')}</p> : null}
                {!loading && rows.length === 0 ? <EmptyState message={t('documents.library.empty')} /> : null}

                {rows.length > 0 && (
                    <div className="admin-mediaGrid">
                        {rows.map((media) => (
                            <article key={media.id} className="admin-mediaCard">
                                <a className="admin-mediaCard__preview" href={media.url} target="_blank" rel="noreferrer">
                                    {media.is_image
                                        ? <img src={media.url} alt={media.alt || media.original_name} loading="lazy" />
                                        : <span className="admin-mediaCard__file">PDF</span>}
                                </a>
                                <div className="admin-mediaCard__body">
                                    <strong>{media.title || media.original_name}</strong>
                                    <span>
                                        {formatSize(media.size)}
                                        {media.width !== null ? t('documents.library.dimensions', { width: media.width, height: media.height }) : null}
                                    </span>
                                    <div className="admin-rowActions">
                                        <button type="button" className="admin-button--link" onClick={() => { setEditing(media); setForm({ title: media.title, alt: media.alt }); }}>{t('documents.library.edit')}</button>
                                        <button type="button" className="admin-button--link is-danger" onClick={() => setRemoving(media)}>{t('documents.library.delete')}</button>
                                    </div>
                                </div>
                            </article>
                        ))}
                    </div>
                )}

                <Pagination page={meta.current_page} lastPage={meta.last_page} total={meta.total} onChange={setPage} />
                    </section>

                    {editing !== null && (
                        <section className="admin-panel">
                    <div className="admin-panel__heading">
                        <h2>{editing.original_name}</h2>
                        <p>{t('documents.library.editLead')}</p>
                    </div>
                    <div className="admin-form admin-form--compact">
                        <label>{t('documents.library.displayName')}<input type="text" value={form.title} onChange={(event) => setForm({ ...form, title: event.target.value })} /></label>
                        <label>{t('documents.library.altText')}<input type="text" value={form.alt} onChange={(event) => setForm({ ...form, alt: event.target.value })} /></label>
                        <div className="admin-actions">
                            <button type="button" className="admin-button--secondary" onClick={() => setEditing(null)}>{t('common.close')}</button>
                            <button type="button" disabled={state.busy} onClick={() => void saveMeta()}>{t('documents.library.save')}</button>
                        </div>
                    </div>
                        </section>
                    )}

                    <ConfirmDialog
                        open={removing !== null}
                        title={t('documents.library.deleteConfirmTitle')}
                        description={t('documents.library.deleteConfirmDescription', { name: removing?.original_name ?? '' })}
                        confirmLabel={t('documents.library.deleteConfirmLabel')}
                        onCancel={() => setRemoving(null)}
                        onConfirm={() => void confirmRemove()}
                    />
                </div>
            )}
        </>
    );
}
