import { FormEvent, useEffect, useMemo, useState } from 'react';
import { AdminSession, Faq, FaqInput, createFaq, errorMessage, fetchFaqs, requestFaqArchive, transitionFaq, updateFaq } from '../api';
import { type MessageKey, useI18n } from '../i18n';

const EMPTY: FaqInput = { question: '', answer: '', category_key: 'items', sort_order: 10, items_assignment: { enabled: false, sort_order: 10, featured: false } };
/** 状態コード → 辞書のキー。表示名そのものは locales/areas/content.ts の faq.status.* にある。 */
const STATUS: Record<Faq['status'], MessageKey> = { draft: 'faq.status.draft', published: 'faq.status.published', archived: 'faq.status.archived' };

export function FaqPage({ session }: { session: AdminSession }) {
    const { t, st, intlLocale } = useI18n();
    const [rows, setRows] = useState<Faq[]>([]);
    const [categories, setCategories] = useState<Record<string, string>>({});
    const [selected, setSelected] = useState<number | null>(null);
    const [form, setForm] = useState<FaqInput>(EMPTY);
    const [busy, setBusy] = useState(false);
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');
    const canPublish = session.permissions.includes('faq.publish');
    const current = useMemo(() => rows.find((row) => row.id === selected) ?? null, [rows, selected]);

    async function load(select?: number | null) {
        const response = await fetchFaqs();
        setRows(response.data); setCategories(response.categories);
        if (select !== undefined) setSelected(select);
    }
    useEffect(() => { load().catch(() => setError(t('faq.loadFailed'))); }, []);
    useEffect(() => {
        if (!current) { setForm(EMPTY); return; }
        setForm({
            question: current.draft_version?.question ?? '', answer: current.draft_version?.answer ?? '',
            category_key: current.category_key, sort_order: current.sort_order,
            items_assignment: {
                enabled: current.items_assignment?.draft_enabled ?? false,
                sort_order: current.items_assignment?.draft_sort_order ?? 0,
                featured: current.items_assignment?.draft_featured ?? false,
            },
        });
    }, [current]);

    async function run(action: () => Promise<unknown>, success: string) {
        setBusy(true); setError(''); setMessage('');
        try { await action(); await load(selected); setMessage(success); }
        catch (reason) { setError(errorMessage(reason, t('faq.actionFailed'))); }
        finally { setBusy(false); }
    }
    async function submit(event: FormEvent) {
        event.preventDefault();
        await run(async () => {
            const saved = current ? await updateFaq(current.id, form) : await createFaq(form);
            setSelected(saved.id);
        }, current ? t('faq.draftSaved') : t('faq.createdAsDraft'));
    }

    return <div className="admin-faq-layout">
        <section className="admin-panel admin-faq-list" aria-labelledby="faq-list-title">
            <div className="admin-panel__heading"><div><p className="admin-eyebrow">FAQ MASTER</p><h2 id="faq-list-title">{t('faq.listTitle')}</h2></div><button className="admin-button--secondary" type="button" onClick={() => setSelected(null)}>{t('faq.new')}</button></div>
            {rows.length === 0 ? <p className="admin-empty">{t('faq.empty')}</p> : <div className="admin-faq-list__items">
                {rows.map((row) => <button key={row.id} type="button" className={row.id === selected ? 'is-active' : ''} onClick={() => setSelected(row.id)}>
                    <strong>{row.draft_version?.question ?? t('faq.noText')}</strong>
                    <span>{st(row.category_label)} · <span className={`admin-status admin-status--${row.status}`}>{t(STATUS[row.status])}</span></span>
                    <small>{t('faq.listMeta', { placement: row.items_assignment?.enabled ? t('faq.placement.live') : row.items_assignment?.draft_enabled ? t('faq.placement.draft') : t('faq.placement.off'), order: row.sort_order })}</small>
                </button>)}
            </div>}
        </section>
        <section className="admin-panel" aria-labelledby="faq-edit-title">
            <div className="admin-panel__heading"><div><p className="admin-eyebrow">DRAFT EDITOR</p><h2 id="faq-edit-title">{current ? t('faq.editTitle') : t('faq.newTitle')}</h2></div>{current ? <span className={`admin-status admin-status--${current.status}`}>{t(STATUS[current.status])}</span> : null}</div>
            {current?.status === 'published' && current.current_version_id !== current.draft_version_id ? <p className="admin-message">{t('faq.pendingDraftNote')}</p> : null}
            <form className="admin-form admin-form--grid" onSubmit={submit}>
                <label className="is-wide">{t('faq.field.question')}<input value={form.question} onChange={(e) => setForm({...form, question:e.target.value})} required maxLength={500}/></label>
                <label className="is-wide">{t('faq.field.answer')}<textarea rows={7} value={form.answer} onChange={(e) => setForm({...form, answer:e.target.value})} required maxLength={5000}/></label>
                <label>{t('faq.field.category')}<select value={form.category_key} onChange={(e) => setForm({...form, category_key:e.target.value})}>{Object.entries(categories).map(([key,label]) => <option key={key} value={key}>{st(label)}</option>)}</select></label>
                <label>{t('faq.field.masterOrder')}<input type="number" min="0" max="9999" value={form.sort_order} onChange={(e) => setForm({...form, sort_order:Number(e.target.value)})}/></label>
                <fieldset className="admin-fieldset"><legend>{t('faq.items.legend')}</legend>
                    <label className="admin-checkbox"><input type="checkbox" checked={form.items_assignment.enabled} onChange={(e) => setForm({...form, items_assignment:{...form.items_assignment,enabled:e.target.checked}})}/>{t('faq.items.enabled')}</label>
                    <label>{t('faq.items.order')}<input type="number" min="0" max="9999" value={form.items_assignment.sort_order} onChange={(e) => setForm({...form, items_assignment:{...form.items_assignment,sort_order:Number(e.target.value)}})}/></label>
                    <label className="admin-checkbox"><input type="checkbox" checked={form.items_assignment.featured} onChange={(e) => setForm({...form, items_assignment:{...form.items_assignment,featured:e.target.checked}})}/>{t('faq.items.featured')}</label>
                </fieldset>
                {error && <p className="admin-message is-error" role="alert">{error}</p>}{message && <p className="admin-message" role="status">{message}</p>}
                <div className="admin-actions"><button type="submit" disabled={busy}>{busy ? t('faq.saving') : t('faq.saveDraft')}</button>
                    {current ? <button type="button" className="admin-button--secondary" onClick={() => window.alert(`${current.draft_version?.question ?? ''}\n\n${current.draft_version?.answer ?? ''}`)}>{t('faq.preview')}</button> : null}
                    {current && canPublish ? <button type="button" disabled={busy} onClick={() => run(() => transitionFaq(current.id,'publish'), current.status === 'archived' ? t('faq.republished') : t('faq.published'))}>{current.status === 'archived' ? t('faq.republish') : t('faq.publish')}</button> : null}
                    {current && canPublish && current.status !== 'archived' ? <button type="button" className="admin-button--secondary" disabled={busy} onClick={() => run(() => transitionFaq(current.id,'archive'),t('faq.archived'))}>{t('faq.archive')}</button> : null}
                    {current && !canPublish && current.status !== 'archived' ? <button type="button" className="admin-button--secondary" disabled={busy} onClick={() => run(() => requestFaqArchive(current.id),t('faq.archiveRequested'))}>{t('faq.requestArchive')}</button> : null}
                </div>
            </form>
            {current ? <details className="admin-faq-history"><summary>{t('faq.history.summary', { count: current.versions.length })}</summary><ol>{current.versions.map((v) => <li key={v.id}>v{v.version_number} · {v.created_at ? new Date(v.created_at).toLocaleString(intlLocale) : t('faq.history.noDate')}{v.id === current.current_version_id ? t('faq.history.publishedMark') : ''}{v.id === current.draft_version_id ? t('faq.history.draftMark') : ''}</li>)}</ol></details> : null}
        </section>
    </div>;
}
