import { ChangeEvent, useCallback, useEffect, useMemo, useState } from 'react';
import {
    DocumentInput,
    PublicDocument,
    createDocument,
    errorMessage,
    fetchDocuments,
    replaceDocumentPdf,
    transitionDocument,
    updateDocument,
} from '../api';
import { EmptyState } from './EmptyState';
import { StatusMessage, initialSubmitState } from './StatusMessage';
import { type MessageKey, useI18n } from '../i18n';

const emptyForm: DocumentInput = {
    title: '', description: '', category_key: 'general', sort_order: 0, version_label: '', revision_date: '',
};

/** 公開状態コード → 辞書のキー。表示名は locales の documents.status.* にある。 */
const statusKeys: Record<PublicDocument['status'], MessageKey> = {
    draft: 'documents.status.draft', published: 'documents.status.published', archived: 'documents.status.archived',
};

function formatSize(bytes: number): string {
    return bytes < 1024 * 1024 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

export function DocumentManagementPanel() {
    const { t, st, intlLocale } = useI18n();
    const [rows, setRows] = useState<PublicDocument[]>([]);
    const [categories, setCategories] = useState<Record<string, string>>({ general: t('documents.categoryGeneral') });
    const [maxKilobytes, setMaxKilobytes] = useState(10240);
    const [createForm, setCreateForm] = useState<DocumentInput>(emptyForm);
    const [createPdf, setCreatePdf] = useState<File | null>(null);
    const [editing, setEditing] = useState<PublicDocument | null>(null);
    const [editForm, setEditForm] = useState<DocumentInput>(emptyForm);
    const [replacement, setReplacement] = useState<File | null>(null);
    const [state, setState] = useState(initialSubmitState);
    const [loading, setLoading] = useState(true);

    const categoryOptions = useMemo(() => Object.entries(categories), [categories]);
    const load = useCallback(async () => {
        setLoading(true);
        try {
            const result = await fetchDocuments();
            setRows(result.data);
            setCategories(result.categories);
            setMaxKilobytes(result.maxKilobytes);
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('documents.loadFailed')), success: '' });
        } finally {
            setLoading(false);
        }
        // t は依存に入れない。入れると表示言語を切り替えるたびに一覧を取り直してしまう。
    }, []);

    useEffect(() => { void load(); }, [load]);

    function changeForm(setter: (value: DocumentInput) => void, form: DocumentInput, key: keyof DocumentInput, value: string) {
        setter({ ...form, [key]: key === 'sort_order' ? Number(value) : value });
    }

    function fileFrom(event: ChangeEvent<HTMLInputElement>, setter: (file: File | null) => void) {
        setter(event.target.files?.[0] ?? null);
    }

    async function onCreate() {
        if (!createPdf) {
            setState({ busy: false, error: t('documents.pdfRequired'), success: '' });
            return;
        }
        setState({ busy: true, error: '', success: '' });
        try {
            await createDocument(createForm, createPdf);
            setCreateForm(emptyForm);
            setCreatePdf(null);
            await load();
            setState({ busy: false, error: '', success: t('documents.created') });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('documents.createFailed')), success: '' });
        }
    }

    function beginEdit(document: PublicDocument) {
        setEditing(document);
        setReplacement(null);
        setEditForm({
            title: document.title,
            description: document.description ?? '',
            category_key: document.category_key,
            sort_order: document.sort_order,
            version_label: document.current_version?.version_label ?? '',
            revision_date: document.current_version?.revision_date ?? '',
        });
    }

    async function onSave() {
        if (!editing) return;
        setState({ busy: true, error: '', success: '' });
        try {
            await updateDocument(editing.id, editForm);
            await load();
            setEditing(null);
            setState({ busy: false, error: '', success: t('documents.updated') });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('documents.updateFailed')), success: '' });
        }
    }

    async function onReplace() {
        if (!editing || !replacement) return;
        setState({ busy: true, error: '', success: '' });
        try {
            await replaceDocumentPdf(editing.id, editForm, replacement);
            await load();
            setEditing(null);
            setState({ busy: false, error: '', success: t('documents.replaced') });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('documents.replaceFailed')), success: '' });
        }
    }

    async function onTransition(document: PublicDocument, action: 'publish' | 'unpublish' | 'archive') {
        setState({ busy: true, error: '', success: '' });
        try {
            await transitionDocument(document.id, action);
            await load();
            setState({ busy: false, error: '', success: action === 'publish' ? t('documents.published') : action === 'unpublish' ? t('documents.unpublished') : t('documents.archived') });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('documents.transitionFailed')), success: '' });
        }
    }

    return (
        <>
            <section className="admin-panel admin-documentNotice">
                <strong>{t('documents.noticeTitle')}</strong>
                <p>{t('documents.noticeBody')}</p>
            </section>

            <section className="admin-panel">
                <div className="admin-panel__heading"><h2>{t('documents.createTitle')}</h2><p>{t('documents.createLead')}</p></div>
                <div className="admin-form admin-form--grid">
                    <label>{t('documents.field.title')}<input value={createForm.title} onChange={(e) => changeForm(setCreateForm, createForm, 'title', e.target.value)} /></label>
                    <label>{t('documents.field.category')}<select value={createForm.category_key} onChange={(e) => changeForm(setCreateForm, createForm, 'category_key', e.target.value)}>{categoryOptions.map(([key, label]) => <option key={key} value={key}>{st(label)}</option>)}</select></label>
                    <label>{t('documents.field.revisionDate')}<input type="date" value={createForm.revision_date} onChange={(e) => changeForm(setCreateForm, createForm, 'revision_date', e.target.value)} /></label>
                    <label>{t('documents.field.version')}<input value={createForm.version_label} placeholder={t('documents.field.versionPlaceholder')} onChange={(e) => changeForm(setCreateForm, createForm, 'version_label', e.target.value)} /></label>
                    <label>{t('documents.field.sortOrder')}<input type="number" min="0" max="9999" value={createForm.sort_order} onChange={(e) => changeForm(setCreateForm, createForm, 'sort_order', e.target.value)} /></label>
                    <label>PDF<input type="file" accept="application/pdf,.pdf" onChange={(e) => fileFrom(e, setCreatePdf)} /></label>
                    <label className="is-wide">{t('documents.field.description')}<textarea rows={3} value={createForm.description} onChange={(e) => changeForm(setCreateForm, createForm, 'description', e.target.value)} /></label>
                    <div className="admin-actions"><button type="button" disabled={state.busy} onClick={() => void onCreate()}>{t('documents.createSubmit')}</button></div>
                </div>
                <p className="admin-panel__foot">{t('documents.uploadHint', { size: Math.round(maxKilobytes / 1024) })}</p>
                <StatusMessage state={state} />
            </section>

            <section className="admin-panel">
                <div className="admin-panel__heading"><h2>{t('documents.listTitle')}</h2><p>{t('documents.listLead', { count: rows.length })}</p></div>
                {loading ? <p className="admin-loading" role="status">{t('documents.loading')}</p> : null}
                {!loading && rows.length === 0 ? <EmptyState message={t('documents.empty')} /> : null}
                {rows.length > 0 && <div className="admin-documentList">{rows.map((document) => (
                    <article key={document.id} className="admin-documentCard">
                        <div className="admin-documentCard__heading">
                            <div><span className={`admin-status admin-status--${document.status}`}>{t(statusKeys[document.status])}</span><h3>{document.title}</h3><p>{t('documents.cardMeta', { category: st(document.category_label), order: document.sort_order })}</p></div>
                            <div className="admin-rowActions">
                                <button type="button" className="admin-button--link" onClick={() => beginEdit(document)}>{t('documents.editAndHistory')}</button>
                                {document.status === 'draft' ? <button type="button" className="admin-button--link" disabled={state.busy} onClick={() => void onTransition(document, 'publish')}>{t('documents.action.publish')}</button> : null}
                                {document.status === 'published' ? <button type="button" className="admin-button--link" disabled={state.busy} onClick={() => void onTransition(document, 'unpublish')}>{t('documents.action.unpublish')}</button> : null}
                                {document.status === 'archived' ? <button type="button" className="admin-button--link" disabled={state.busy} onClick={() => void onTransition(document, 'publish')}>{t('documents.action.republish')}</button> : null}
                                {document.status !== 'archived' ? <button type="button" className="admin-button--link is-danger" disabled={state.busy} onClick={() => void onTransition(document, 'archive')}>{t('documents.action.archive')}</button> : null}
                            </div>
                        </div>
                        {document.description && <p className="admin-documentCard__description">{document.description}</p>}
                        {document.current_version ? <p className="admin-documentCard__current"><a href={document.current_version.preview_url} target="_blank" rel="noreferrer">{t('documents.openCurrentPdf')}</a>{document.current_version.revision_date ? t('documents.currentRevisionDate', { date: document.current_version.revision_date }) : null}{document.current_version.version_label ? t('documents.currentVersionLabel', { label: document.current_version.version_label }) : null}</p> : null}
                    </article>
                ))}</div>}
            </section>

            {editing && <section className="admin-panel admin-documentEditor">
                <div className="admin-panel__heading"><h2>{editing.title}</h2><p>{t('documents.editLead')}</p></div>
                <div className="admin-form admin-form--grid">
                    <label>{t('documents.field.title')}<input value={editForm.title} onChange={(e) => changeForm(setEditForm, editForm, 'title', e.target.value)} /></label>
                    <label>{t('documents.field.category')}<select value={editForm.category_key} onChange={(e) => changeForm(setEditForm, editForm, 'category_key', e.target.value)}>{categoryOptions.map(([key, label]) => <option key={key} value={key}>{st(label)}</option>)}</select></label>
                    <label>{t('documents.field.revisionDate')}<input type="date" value={editForm.revision_date} onChange={(e) => changeForm(setEditForm, editForm, 'revision_date', e.target.value)} /></label>
                    <label>{t('documents.field.version')}<input value={editForm.version_label} placeholder={t('documents.field.versionPlaceholder')} onChange={(e) => changeForm(setEditForm, editForm, 'version_label', e.target.value)} /></label>
                    <label>{t('documents.field.sortOrder')}<input type="number" min="0" max="9999" value={editForm.sort_order} onChange={(e) => changeForm(setEditForm, editForm, 'sort_order', e.target.value)} /></label>
                    <label className="is-wide">{t('documents.field.description')}<textarea rows={3} value={editForm.description} onChange={(e) => changeForm(setEditForm, editForm, 'description', e.target.value)} /></label>
                    <div className="admin-actions"><button type="button" className="admin-button--secondary" onClick={() => setEditing(null)}>{t('common.close')}</button><button type="button" disabled={state.busy} onClick={() => void onSave()}>{t('documents.saveDetails')}</button></div>
                </div>
                <div className="admin-documentReplace">
                    <h3>{t('documents.replaceTitle')}</h3><p>{t('documents.replaceLead')}</p>
                    <input type="file" accept="application/pdf,.pdf" onChange={(e) => fileFrom(e, setReplacement)} />
                    <button type="button" className="admin-button--secondary" disabled={state.busy || !replacement} onClick={() => void onReplace()}>{t('documents.replaceSubmit')}</button>
                </div>
                <div className="admin-tableWrap"><table className="admin-table"><thead><tr><th>{t('documents.versions.current')}</th><th>{t('documents.field.version')}</th><th>{t('documents.field.revisionDate')}</th><th>PDF</th><th>{t('documents.versions.registeredAt')}</th><th>{t('documents.versions.registeredBy')}</th></tr></thead><tbody>{editing.versions.map((version) => <tr key={version.id}><td>{version.is_current ? t('documents.versions.isCurrent') : t('documents.versions.isPrevious')}</td><td>{version.version_label || '—'}</td><td>{version.revision_date || '—'}</td><td><a href={version.preview_url} target="_blank" rel="noreferrer">{t('documents.openPdf')}</a><span className="admin-table__sub">{formatSize(version.size)}</span></td><td>{version.registered_at ? new Date(version.registered_at).toLocaleDateString(intlLocale) : '—'}</td><td>{version.registered_by || '—'}</td></tr>)}</tbody></table></div>
            </section>}
        </>
    );
}
