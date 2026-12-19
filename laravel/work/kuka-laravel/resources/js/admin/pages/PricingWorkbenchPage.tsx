import { useEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { AdminSession, errorMessage } from '../api';
import { PageHeader } from '../components/PageHeader';
import { StatusMessage, initialSubmitState } from '../components/StatusMessage';
import { type MessageKey, type Translate, useI18n } from '../i18n';
import { calculatePreview } from '../lib/price';
import { publishBlockers, sameScheduleSettings, type PublishBlocker } from '../lib/pricingPublishState';
import { baselinePreview as previewBaseline, tierBaselinePreview, tierBaselineReference, normalizeCoefficient, normalizeSignedAdjustment } from '../lib/pricingPreview';
import {
    PricingCategory, PricingConfiguration, PricingHistory, PricingHistoryFilter, PricingRow,
    PricingSnapshot, PricingSchedule, PricingWorkspace, fetchExternalPricing, fetchPricing,
    fetchPricingHistory, pricingCategories, pricingCategoryKeys, savePricing, savePricingSchedule,
    publishPricingSnapshot, republishPricingSnapshot, savePricingSourceSetting,
} from '../pricingApi';
import '../../../css/admin-pricing-workbench.css';

const clone = <T,>(value: T): T => JSON.parse(JSON.stringify(value));
const same = (left: unknown, right: unknown) => JSON.stringify(left) === JSON.stringify(right);
const dateLabel = (value: string | null | undefined, intlLocale: string) => value ? new Date(value).toLocaleString(intlLocale, {
    timeZone: 'Asia/Tokyo', year: 'numeric', month: 'numeric', day: 'numeric', hour: '2-digit', minute: '2-digit',
}) : '—';
function PriceNumber({ value, prominent = false }: { value: string | number | null | undefined; prominent?: boolean }) {
    const { t, intlLocale } = useI18n();
    return value === null || value === undefined ? <span>—</span> : <span className={`pricing-workbench__amount${prominent ? ' is-prominent' : ''}`}>
        <strong>{Number(value).toLocaleString(intlLocale)}</strong><span>{t('pricing.unitPerGram')}</span>
    </span>;
}
const initialFilters: PricingHistoryFilter = { metal: '', category: '', from: '', to: '', page: 1 };
/** 曜日・基準価格名は辞書のキーで持つ。表示名そのものは locales/areas/pricing.ts にある。 */
const scheduleWeekdays: { value: number; labelKey: MessageKey }[] = [
    { value: 1, labelKey: 'pricing.weekday.mon' }, { value: 2, labelKey: 'pricing.weekday.tue' }, { value: 3, labelKey: 'pricing.weekday.wed' },
    { value: 4, labelKey: 'pricing.weekday.thu' }, { value: 5, labelKey: 'pricing.weekday.fri' }, { value: 6, labelKey: 'pricing.weekday.sat' },
    { value: 0, labelKey: 'pricing.weekday.sun' },
];
const pricingCategoryBaselineKeys: Record<PricingCategory, MessageKey> = {
    business: 'pricing.baselineName.business',
    general: 'pricing.baselineName.general',
    sales: 'pricing.baselineName.sales',
};
const acquisitionStatus = (status: string, hasQuote: boolean, t: Translate): string => t(status === 'failed' ? 'pricing.fetchStatus.failed' : status === 'success' ? 'pricing.fetchStatus.success' : hasQuote ? 'pricing.fetchStatus.lastQuote' : 'pricing.fetchStatus.none');
const acquisitionNotice = (hasQuote: boolean, t: Translate): string => t(hasQuote
    ? 'pricing.fetchNotice.withQuote'
    : 'pricing.fetchNotice.noQuote');
const nextUpdateLabel = (schedule: PricingSchedule, t: Translate, intlLocale: string): string => {
    if (!schedule.enabled) return t('pricing.schedule.stopped');
    if (!schedule.next_run_at) return t('pricing.schedule.nextRunUnset');
    return new Date(schedule.next_run_at).toLocaleString(intlLocale, {
        timeZone: 'Asia/Tokyo', weekday: 'long', hour: '2-digit', minute: '2-digit', hour12: false,
    });
};

function formulaError(a: string, b: string): boolean {
    return normalizeCoefficient(a) === null || normalizeSignedAdjustment(b) === null;
}

const manualPriceError = (value: number | null): boolean => value === null || !Number.isSafeInteger(value) || value < 0;

function validateConfiguration(configuration: PricingConfiguration, external: string | null, t: Translate): string {
    for (const key of pricingCategories) {
        const category = configuration.categories[key];
        const categoryName = t(pricingCategoryKeys[key]);
        if (formulaError(category.baseline.coefficient, category.baseline.adjustment)) return t('pricing.validation.baselineFormula', { category: categoryName });
        const baseline = tierBaselinePreview(external, configuration, key);
        if (external !== null && baseline === null) return t('pricing.validation.baselineRange', { category: categoryName });
        if (category.baseline.mode === 'manual' && manualPriceError(category.baseline.manual_price)) return t('pricing.validation.baselineManual', { category: categoryName });
        if (category.enabled && !category.items.some((row) => row.is_published)) return t('pricing.validation.needsPublishedGrade', { category: categoryName });
        for (const row of category.items) {
            if (!row.display_name.trim()) return t('pricing.validation.gradeName', { category: categoryName });
            if (formulaError(row.coefficient, row.adjustment)) return t('pricing.validation.rowFormula', { category: categoryName, name: row.display_name });
            if (row.value_mode === 'manual' && manualPriceError(row.manual_price)) return t('pricing.validation.rowManual', { category: categoryName, name: row.display_name });
            const selectedBase = category.baseline.mode === 'manual' ? category.baseline.manual_price : baseline;
            const reference = row.x_source === 'kuka' ? selectedBase === null ? null : String(selectedBase) : external;
            const value = reference === null ? null : calculatePreview(reference, row.coefficient, row.adjustment);
            if (value !== null && (value < 0 || !Number.isSafeInteger(value))) return t('pricing.validation.rowRange', { category: categoryName, name: row.display_name });
        }
    }
    return '';
}

function RunDetail({ run }: { run: PricingSnapshot }) {
    const { t, intlLocale } = useI18n();
    return <div className="pricing-workbench__run-detail">
        <p>{t('pricing.run.times', { published: dateLabel(run.published_at, intlLocale), displayed: dateLabel(run.display_at, intlLocale) })}</p>
        {Object.entries(run.metals).map(([code, item]) => <section key={code}>
            {pricingCategories.map((category) => {
                const tier = item.tiers?.[category] ?? { auto_base: item.auto_base, manual_base: item.manual_base, selected_base: item.selected_base, public_base: item.public_base, is_public: true, prices: item.prices[category] ?? [] };
                return <div key={category}>
                <h5>{t(pricingCategoryKeys[category])}</h5>
                <p>{t('pricing.run.publicBase')}<PriceNumber value={tier.public_base} />{t('pricing.run.autoBase')}<PriceNumber value={tier.auto_base} />{t('pricing.run.manualBase')}<PriceNumber value={tier.manual_base} />{t('pricing.run.listingSeparator')}{tier.is_public ? t('pricing.listing.listed') : t('pricing.listing.unlisted')}</p>
                {tier.prices?.length ? <div className="admin-tableWrap"><table className="admin-table">
                    <thead><tr><th>{t('pricing.run.colGrade')}</th><th>{t('pricing.run.colCalculated')}</th><th>{t('pricing.run.colManual')}</th><th>{t('pricing.run.colSelected')}</th><th>{t('pricing.run.colPrice')}</th></tr></thead>
                    <tbody>{tier.prices.map((row) => <tr key={row.key}>
                        <th scope="row">{row.display_name}</th><td><PriceNumber value={row.calculated_price} /></td>
                        <td><PriceNumber value={row.manual_price} /></td><td>{row.selected_value}</td><td><PriceNumber value={row.price} /></td>
                    </tr>)}</tbody>
                </table></div> : <p>{t('pricing.run.noPrices')}</p>}
            </div>})}
        </section>)}
    </div>;
}

export function PricingWorkbenchPage({ session, onUnsavedChange }: {
    session: AdminSession; onUnsavedChange?: (dirty: boolean) => void;
}) {
    const { t, st, intlLocale } = useI18n();
    const canEdit = session.permissions.includes('prices.edit');
    const canPublish = session.permissions.includes('prices.publish');
    const [workspace, setWorkspace] = useState<PricingWorkspace | null>(null);
    const [selected, setSelected] = useState('');
    const [configuration, setConfiguration] = useState<PricingConfiguration | null>(null);
    const [reason, setReason] = useState('');
    const [publishTime, setPublishTime] = useState(() => new Date().toLocaleTimeString('ja-JP', { timeZone: 'Asia/Tokyo', hour: '2-digit', minute: '2-digit', hour12: false }));
    const [publishReason, setPublishReason] = useState('');
    const [publishDialogOpen, setPublishDialogOpen] = useState(false);
    const [headerActions, setHeaderActions] = useState<HTMLElement | null>(null);
    const publishButton = useRef<HTMLButtonElement>(null);
    const publishTimeInput = useRef<HTMLInputElement>(null);
    const saveInFlight = useRef(false);
    const publishRequestKey = useRef<string | null>(null);
    const [category, setCategory] = useState<PricingCategory>('business');
    const [copyFrom, setCopyFrom] = useState<PricingCategory>('business');
    const [copyManualPrices, setCopyManualPrices] = useState(false);
    const [schedule, setSchedule] = useState<PricingSchedule | null>(null);
    const [sourceChoice, setSourceChoice] = useState<'tanaka' | 'netjapan' | 'apre'>('tanaka');
    const [state, setState] = useState(initialSubmitState);
    const [fetchState, setFetchState] = useState(initialSubmitState);
    const [scheduleState, setScheduleState] = useState(initialSubmitState);
    const [sourceState, setSourceState] = useState(initialSubmitState);
    const [pricingRefreshFailed, setPricingRefreshFailed] = useState(false);
    const [loadError, setLoadError] = useState('');
    const [history, setHistory] = useState<PricingHistory | null>(null);
    const [filters, setFilters] = useState(initialFilters);
    const [appliedFilters, setAppliedFilters] = useState(initialFilters);
    const [historyError, setHistoryError] = useState('');
    const [historyBusy, setHistoryBusy] = useState(false);
    const [historyRevision, setHistoryRevision] = useState(0);
    const metal = workspace?.metals.find((item) => item.code === selected);
    const dirty = configuration !== null && metal !== undefined && !same(configuration, metal.draft);
    const scheduleDirty = schedule !== null && workspace !== null && !sameScheduleSettings(schedule, workspace.schedule);
    const sourceDirty = workspace?.source_setting !== null && workspace?.source_setting !== undefined
        && sourceChoice !== workspace.source_setting.precious_group_source;
    const unpublishedConfiguration = workspace?.metals.some((item) => item.approved !== null
        && (!item.latest_run || !same(item.approved, item.latest_run.configuration))) ?? false;
    const hasApprovedConfiguration = workspace?.metals.length === 4 && workspace.metals.every((item) => item.approved !== null);
    const busy = state.busy || fetchState.busy || scheduleState.busy || sourceState.busy;
    const publicationBlockers = publishBlockers({ canPublish, dirty, scheduleDirty, sourceDirty, busy,
        refreshFailed: pricingRefreshFailed, unpublishedConfiguration, hasApprovedConfiguration: !!hasApprovedConfiguration });
    const canOpenPublish = publicationBlockers.length === 0;
    const publicationMessages: Record<PublishBlocker, MessageKey> = {
        permission: 'pricing.block.permission', busy: 'pricing.block.busy', priceUnsaved: 'pricing.block.priceUnsaved',
        scheduleUnsaved: 'pricing.block.scheduleUnsaved', sourceUnsaved: 'pricing.block.sourceUnsaved',
        refreshFailed: 'pricing.block.refreshFailed', missingSaved: 'pricing.block.missingSaved', noChanges: 'pricing.block.noChanges',
    };
    const baselinePreview = useMemo(() => configuration && metal?.external_price != null
        ? tierBaselinePreview(String(metal.external_price), configuration, category)
        : null, [configuration, metal, category]);

    useEffect(() => { setHeaderActions(document.getElementById('admin-price-header-actions')); }, []);
    useEffect(() => {
        if (!publishDialogOpen) return;
        publishTimeInput.current?.focus();
        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape' && !state.busy) { setPublishDialogOpen(false); publishButton.current?.focus(); }
        };
        document.addEventListener('keydown', onKeyDown);
        return () => document.removeEventListener('keydown', onKeyDown);
    }, [publishDialogOpen, state.busy]);

    useEffect(() => {
        let active = true;
        fetchPricing().then((data) => {
            if (!active) return;
            setWorkspace(data);
            setSelected(data.metals[0]?.code ?? '');
            setConfiguration(data.metals[0] ? clone(data.metals[0].draft) : null);
            setSchedule(clone(data.schedule));
            if (data.source_setting) setSourceChoice(data.source_setting.precious_group_source);
        }).catch((error) => active && setLoadError(errorMessage(error, t('pricing.error.load'))));
        return () => { active = false; };
    }, []);

    useEffect(() => {
        const unsaved = dirty || scheduleDirty || sourceDirty || busy;
        onUnsavedChange?.(unsaved);
        const beforeUnload = (event: BeforeUnloadEvent) => {
            if (unsaved) { event.preventDefault(); event.returnValue = ''; }
        };
        window.addEventListener('beforeunload', beforeUnload);
        return () => { window.removeEventListener('beforeunload', beforeUnload); onUnsavedChange?.(false); };
    }, [dirty, scheduleDirty, sourceDirty, busy, onUnsavedChange]);

    useEffect(() => {
        let active = true;
        setHistoryBusy(true); setHistoryError('');
        fetchPricingHistory(appliedFilters).then((data) => active && setHistory(data))
            .catch((error) => active && setHistoryError(errorMessage(error, t('pricing.error.history'))))
            .finally(() => active && setHistoryBusy(false));
        return () => { active = false; };
    }, [appliedFilters, historyRevision]);

    async function reloadConfiguration() {
        if (busy || (dirty && !window.confirm(t('pricing.confirm.reload')))) return;
        setState({ busy: true, success: '', error: '' });
        try {
            const data = await fetchPricing();
            setWorkspace(data);
            const current = data.metals.find((item) => item.code === selected);
            if (current) setConfiguration(clone(current.draft));
            setPricingRefreshFailed(false);
            setSchedule((current) => current && { ...current, next_run_at: data.schedule.next_run_at });
            setReason('');
            setState({ busy: false, error: '', success: t('pricing.success.reloaded') });
        } catch (error) { setState({ busy: false, success: '', error: errorMessage(error, t('pricing.error.reload')) }); }
    }

    async function submit() {
        if (!metal || !configuration || busy || saveInFlight.current || !dirty) return;
        if (dirty) {
            const problem = validateConfiguration(configuration, metal.external_price, t);
            if (problem) { setState({ busy: false, success: '', error: problem }); return; }
        }
        saveInFlight.current = true;
        setState({ busy: true, error: '', success: '' });
        try {
            let savedMetal;
            try {
                savedMetal = await savePricing(metal.code, false, { version: metal.version, reason, configuration });
            } catch (error) {
                setState({ busy: false, success: '', error: errorMessage(error, t('pricing.error.save')) });
                return;
            }
            setWorkspace((current) => current && {
                ...current,
                metals: current.metals.map((item) => item.code === savedMetal.code ? savedMetal : item),
            });
            setConfiguration(clone(savedMetal.draft));
            setReason('');
            try {
                const data = await fetchPricing();
                setWorkspace(data);
                const updated = data.metals.find((item) => item.code === selected);
                if (updated) setConfiguration(clone(updated.draft));
                setPricingRefreshFailed(false);
                setSchedule((current) => current && { ...current, next_run_at: data.schedule.next_run_at });
                setState({ busy: false, error: '', success: t('pricing.success.saved') });
            } catch (error) {
                setPricingRefreshFailed(true);
                setState({
                    busy: false,
                    success: t('pricing.success.savedOnly'),
                    error: errorMessage(error, t('pricing.error.refetch')),
                });
            }
        } finally {
            saveInFlight.current = false;
        }
    }

    async function submitPublish(republishId?: number) {
        if (dirty || scheduleDirty || busy || !canPublish || (!republishId && !canOpenPublish)) return;
        if (!/^([01]\d|2[0-3]):[0-5]\d$/.test(publishTime)) {
            setState({ busy: false, success: '', error: t('pricing.error.publishTime') }); return;
        }
        if (republishId && !window.confirm(t('pricing.confirm.republish'))) return;
        setState({ busy: true, success: '', error: '' });
        try {
            publishRequestKey.current ??= crypto.randomUUID();
            if (republishId) await republishPricingSnapshot(republishId, publishTime, publishReason, publishRequestKey.current);
            else await publishPricingSnapshot(publishTime, publishReason, publishRequestKey.current);
            const data = await fetchPricing();
            setWorkspace(data);
            setHistoryRevision((value) => value + 1);
            setPublishReason('');
            publishRequestKey.current = null;
            setPublishDialogOpen(false);
            publishButton.current?.focus();
            setState({ busy: false, success: t('pricing.success.published'), error: '' });
        } catch (error) { setState({ busy: false, success: '', error: errorMessage(error, t('pricing.error.publish')) }); }
    }

    async function retrieveExternal() {
        if (busy) return;
        setFetchState({ busy: true, success: '', error: '' });
        try {
            const result = await fetchExternalPricing();
            const data = await fetchPricing();
            // Quote refresh never replaces an in-progress configuration or its concurrency version.
            setWorkspace((current) => current === null ? data : { ...current, metals: current.metals.map((item) => {
                const fresh = data.metals.find((next) => next.code === item.code);
                return fresh ? { ...item, external_price: fresh.external_price, external_published_at: fresh.external_published_at, external_fetched_at: fresh.external_fetched_at, external_fetch_status: fresh.external_fetch_status } : item;
            }) });
            const failures = Object.entries(result.results).filter(([, value]) => value.status !== 'success');
            const successes = Object.keys(result.results).length - failures.length;
            setFetchState({ busy: false,
                error: failures.length ? t('pricing.error.externalFetch', { notice: acquisitionNotice(data.metals.some((item) => item.external_price !== null), t) }) : '',
                success: successes ? t('pricing.success.externalFetch', { count: successes }) : '' });
        } catch { setFetchState({ busy: false, success: '', error: t('pricing.error.externalFetch', { notice: acquisitionNotice(workspace?.metals.some((item) => item.external_price !== null) ?? false, t) }) }); }
    }

    async function submitSchedule() {
        if (!schedule || busy) return;
        if (!schedule.weekdays.length || schedule.weekdays.length > 7 || schedule.weekdays.some((weekday) => !Number.isInteger(weekday) || weekday < 0 || weekday > 6) || new Set(schedule.weekdays).size !== schedule.weekdays.length) {
            setScheduleState({ busy: false, success: '', error: t('pricing.error.scheduleWeekdays') }); return;
        }
        if (!schedule.times.length || schedule.times.length > 48 || schedule.times.some((time) => !/^(?:[01]\d|2[0-3]):[0-5]\d$/.test(time)) || new Set(schedule.times).size !== schedule.times.length) {
            setScheduleState({ busy: false, success: '', error: t('pricing.error.scheduleTimes') }); return;
        }
        setScheduleState({ busy: true, error: '', success: '' });
        try {
            await savePricingSchedule({ ...schedule, weekdays: [...schedule.weekdays].sort((a, b) => a - b), times: [...schedule.times].sort() });
            const data = await fetchPricing();
            setWorkspace((current) => current && { ...current, schedule: data.schedule });
            setSchedule(clone(data.schedule));
            setScheduleState({ busy: false, error: '', success: t('pricing.success.scheduleSaved') });
        } catch (error) { setScheduleState({ busy: false, success: '', error: errorMessage(error, t('pricing.error.scheduleSave')) }); }
    }

    async function submitSourceSetting() {
        if (!workspace?.source_setting || !sourceDirty || busy) return;
        if (!window.confirm(t('pricing.confirm.sourceChange'))) return;
        setSourceState({ busy: true, error: '', success: '' });
        try {
            const saved = await savePricingSourceSetting({
                precious_group_source: sourceChoice,
                version: workspace.source_setting.version,
            });
            setWorkspace((current) => current && { ...current, source_setting: saved });
            setSourceChoice(saved.precious_group_source);
            setSourceState({ busy: false, error: '', success: t('pricing.success.sourceSaved') });
        } catch (error) {
            setSourceState({ busy: false, success: '', error: errorMessage(error, t('pricing.error.sourceSave')) });
        }
    }

    async function openPublish() {
        if (!canOpenPublish) return;
        setPublishDialogOpen(true);
    }

    function updateRow(index: number, patch: Partial<PricingRow>) {
        if (!configuration) return;
        const current = configuration.categories[category];
        setConfiguration({ ...configuration, categories: { ...configuration.categories, [category]: { ...current, items: current.items.map((row, position) => position === index ? { ...row, ...patch } : row) } } });
    }

    function moveRow(index: number, direction: number) {
        if (!configuration) return;
        const current = configuration.categories[category];
        const items = [...current.items];
        [items[index], items[index + direction]] = [items[index + direction], items[index]];
        setConfiguration({ ...configuration, categories: { ...configuration.categories, [category]: { ...current, items: items.map((row, position) => ({ ...row, sort_order: position })) } } });
    }

    function copyCategory() {
        if (!configuration || !canEdit || busy || copyFrom === category) return;
        const source = configuration.categories[copyFrom];
        const target = configuration.categories[category];
        if (target.items.length && !window.confirm(t('pricing.confirm.copyOverwrite', { target: t(pricingCategoryKeys[category]), source: t(pricingCategoryKeys[copyFrom]) }))) return;
        const items = source.items.map((row, index) => ({ ...clone(row),
            sort_order: index, manual_price: copyManualPrices ? row.manual_price : null,
        }));
        setConfiguration({ ...configuration, categories: {
            ...configuration.categories, [category]: { ...target, items },
        } });
        setState({ busy: false, error: '', success: copyManualPrices
            ? t('pricing.success.copiedWithManual')
            : t('pricing.success.copied') });
    }

    if (loadError) return <><PageHeader title={t('nav.prices.label')} description={t('pricing.loadErrorDescription')} /><p className="admin-message admin-message--error" role="alert">{loadError}</p><button type="button" onClick={() => window.location.reload()}>{t('pricing.reloadPage')}</button></>;
    if (!workspace || !schedule) return <p className="admin-loading" role="status">{t('pricing.loading')}</p>;
    if (!metal || !configuration) return <p className="admin-message" role="status">{t('pricing.noMetals')}</p>;
    const currentCategory = configuration.categories[category];
    const baselineLabel = t(pricingCategoryBaselineKeys[category]);
    const baselineAuto = baselinePreview;
    const baselineCandidate = currentCategory.baseline.mode === 'manual' ? currentCategory.baseline.manual_price : baselinePreview;

    return <div className="pricing-workbench">
        {headerActions ? createPortal(<div className="admin-priceActions" role="region" aria-label={t('pricing.actions.aria')}>
            <div className="admin-priceActions__state"><span>{t('pricing.actions.settingState')}</span><strong>{dirty || scheduleDirty || sourceDirty ? t('pricing.actions.unsaved') : t('pricing.actions.saved')}</strong></div>
            <div className="admin-priceActions__state"><span>{t('pricing.actions.publishState')}</span><strong>{dirty || scheduleDirty || sourceDirty ? t('pricing.actions.saveBeforePublish') : unpublishedConfiguration ? t('pricing.actions.unpublishedChanges') : !hasApprovedConfiguration ? t('pricing.actions.missingSaved') : t('pricing.actions.published')}</strong></div>
            <div className="admin-priceActions__buttons">
                <button type="button" className="admin-button--secondary" disabled={!canEdit || !dirty || busy} onClick={() => void submit()}>{t('pricing.actions.save')}</button>
                <button ref={publishButton} type="button" disabled={!canOpenPublish} aria-describedby={!canOpenPublish ? 'pricing-publish-reasons' : undefined} onClick={() => void openPublish()}>{t('pricing.actions.publish')}</button>
            </div>
            {!canOpenPublish && <div id="pricing-publish-reasons" className="admin-priceActions__reasons" role="status" aria-live="polite">
                <ul>{publicationBlockers.map((reason) => <li key={reason}>{t(publicationMessages[reason])}</li>)}</ul>
                {publicationBlockers.includes('missingSaved') && <span>{t('pricing.block.missingMetals', {
                    metals: workspace.metals.filter((item) => item.approved === null).map((item) => st(item.name)).join(' / ') || t('pricing.block.metalCount'),
                })}</span>}
                {!dirty && !scheduleDirty && !sourceDirty && !busy && publicationBlockers.some((reason) => reason !== 'noChanges')
                    && <button type="button" className="admin-button--ghost" onClick={() => window.location.reload()}>{t('pricing.block.recheck')}</button>}
            </div>}
        </div>, headerActions) : null}
        <PageHeader title={t('nav.prices.label')} description={t('pricing.description')} />

        <section className="admin-panel pricing-workbench__confirmation" aria-label={t('pricing.check.title')}>
            <div className="admin-panel__heading"><h2>{t('pricing.check.title')}</h2><p>{t('pricing.check.lead')}</p></div>
            <div className="pricing-workbench__metal-grid">{workspace.metals.map((item) => <article className="pricing-workbench__metal-card" key={item.code}>
                <h3>{st(item.name)}</h3>
                <dl>
                    <div><dt>{t('pricing.label.externalPrice')}</dt><dd><PriceNumber value={item.external_price} /></dd></div>
                    <div><dt>{t('pricing.check.externalFetch')}</dt><dd>{acquisitionStatus(item.external_fetch_status, item.external_price !== null, t)}</dd></div>
                    <div className="is-primary"><dt>{t('pricing.check.publicBase')}</dt><dd><PriceNumber value={item.current_public?.base} prominent /></dd></div>
                    <div><dt>{t('pricing.check.publicUpdated')}</dt><dd>{dateLabel(item.current_public?.display_at, intlLocale)}</dd></div>
                    <div><dt>{t('pricing.check.mode')}</dt><dd>{item.current_public?.mode === 'scheduled' ? t('pricing.mode.scheduled') : item.current_public?.mode === 'manual' ? t('pricing.mode.manual') : item.current_public?.mode === 'republish' ? t('pricing.mode.republish') : '—'}</dd></div>
                </dl>
            </article>)}</div>
        </section>

        {workspace.source_setting ? <section className="admin-panel" aria-label={t('pricing.source.aria')}>
            <div className="admin-panel__heading"><h2>{t('pricing.source.title')}</h2><p>{t('pricing.source.lead')}</p></div>
            <fieldset disabled={busy} className="pricing-workbench__fieldset">
                <label className="pricing-workbench__check"><input type="radio" name="precious-group-source" value="tanaka" checked={sourceChoice === 'tanaka'} onChange={() => setSourceChoice('tanaka')} />{t('pricing.source.tanaka')}</label>
                <label className="pricing-workbench__check"><input type="radio" name="precious-group-source" value="netjapan" checked={sourceChoice === 'netjapan'} onChange={() => setSourceChoice('netjapan')} />{t('pricing.source.netjapan')}</label>
                <label className="pricing-workbench__check"><input type="radio" name="precious-group-source" value="apre" checked={sourceChoice === 'apre'} onChange={() => setSourceChoice('apre')} />{t('pricing.source.apre')}</label>
                {sourceChoice === 'apre' && <p>{t('pricing.source.apreDetail')}</p>}
                <div className="admin-actions"><button type="button" disabled={!sourceDirty || busy} onClick={() => void submitSourceSetting()}>{t('pricing.source.save')}</button></div>
            </fieldset>
            <StatusMessage state={sourceState} />
        </section> : null}

        <details className="admin-panel pricing-workbench__schedule">
            <summary><strong>{t('pricing.schedule.summary', { status: schedule.enabled ? t('pricing.state.active') : t('pricing.schedule.stopped') })}</strong><span>{t('pricing.schedule.nextRun', { time: nextUpdateLabel(schedule, t, intlLocale) })}</span>{scheduleDirty ? <span>{t('pricing.schedule.unsaved')}</span> : null}<span className="pricing-workbench__schedule-action">{t('pricing.schedule.open')}</span></summary>
            <div className="pricing-workbench__schedule-body">
            <div className="admin-panel__heading"><h2>{t('pricing.schedule.title')}</h2><p>{t('pricing.schedule.lead')}</p></div>
            <fieldset disabled={!canPublish || busy} className="pricing-workbench__fieldset">
                <label className="pricing-workbench__check"><input type="checkbox" checked={schedule.enabled} onChange={(event) => setSchedule({ ...schedule, enabled: event.target.checked })} />{t('pricing.schedule.enable')}</label>
                <div className="pricing-workbench__schedule-field">
                    <span className="pricing-workbench__schedule-label">{t('pricing.schedule.weekdays')}</span>
                    <div className="admin-weekdayPick">{scheduleWeekdays.map(({ value, labelKey }) => {
                        const selected = schedule.weekdays.includes(value);
                        return <label key={value} className={`admin-weekdayPick__item${selected ? ' is-selected' : ''}`}>
                            <input type="checkbox" checked={selected} onChange={(event) => setSchedule({ ...schedule, weekdays: event.target.checked
                                ? [...schedule.weekdays, value].sort((a, b) => a - b)
                                : schedule.weekdays.filter((weekday) => weekday !== value) })} />
                            <span>{t(labelKey)}</span>
                        </label>;
                    })}</div>
                </div>
                <div className="pricing-workbench__times">{schedule.times.map((time, index) => <div key={index}>
                    <label>{t('pricing.schedule.timeLabel', { number: index + 1 })}<input type="time" step="60" value={time} onChange={(event) => setSchedule({ ...schedule, times: schedule.times.map((item, position) => position === index ? event.target.value : item) })} /></label>
                    <button type="button" className="admin-button--ghost" aria-label={t('pricing.schedule.removeTimeAria', { number: index + 1 })} onClick={() => setSchedule({ ...schedule, times: schedule.times.filter((_, position) => position !== index) })}>{t('pricing.schedule.removeTime')}</button>
                </div>)}</div>
                <div className="admin-actions"><button type="button" className="admin-button--ghost" onClick={() => setSchedule({ ...schedule, times: [...schedule.times, ''] })}>{t('pricing.schedule.addTime')}</button><button type="button" onClick={() => void submitSchedule()}>{t('pricing.schedule.save')}</button></div>
            </fieldset>
            <p className="admin-panel__foot">{t('pricing.schedule.foot')}</p>
            <StatusMessage state={scheduleState} />
            {scheduleState.error ? <button type="button" className="admin-button--ghost" disabled={busy} onClick={async () => {
                if (!window.confirm(t('pricing.confirm.scheduleReload'))) return;
                try { const data = await fetchPricing(); setSchedule(clone(data.schedule)); setWorkspace((current) => current && { ...current, schedule: data.schedule }); setScheduleState(initialSubmitState); }
                catch (error) { setScheduleState({ busy: false, success: '', error: errorMessage(error, t('pricing.error.scheduleReload')) }); }
            }}>{t('pricing.schedule.reload')}</button> : null}
            </div>
        </details>

        <h2 className="pricing-workbench__edit-title">{t('pricing.edit.title')}</h2>
        <div className="pricing-workbench__tabs" aria-label={t('pricing.edit.metalTabsAria')}>{workspace.metals.map((item) => <button type="button" key={item.code} aria-pressed={selected === item.code} disabled={busy}
            onClick={() => {
                if (selected === item.code || (dirty && !window.confirm(t('pricing.confirm.switchMetal')))) return;
                setSelected(item.code); setConfiguration(clone(item.draft)); setReason(''); setState(initialSubmitState);
            }}>{st(item.name)}{item.external_fetch_status === 'failed' ? <span className="pricing-workbench__tab-warning">{t('pricing.edit.tabWarning')}</span> : null}</button>)}</div>

        <div className="pricing-workbench__edit-tools">
            <details className="pricing-workbench__optional-memo"><summary>{t('pricing.memo.add')}</summary><label>{t('pricing.memo.save')}<input maxLength={500} value={reason} disabled={!dirty || !canEdit || busy} onChange={(event) => setReason(event.target.value)} /></label></details>
            {dirty ? <button type="button" className="admin-button--ghost" disabled={busy} onClick={() => setConfiguration(clone(metal.draft))}>{t('pricing.edit.revert')}</button> : null}
        </div>
        <StatusMessage state={state} />

        {publishDialogOpen ? <div className="pricing-workbench__dialog" role="dialog" aria-modal="true" aria-labelledby="pricing-publish-title">
            <button type="button" className="pricing-workbench__dialog-backdrop" aria-label={t('pricing.dialog.cancelAria')} disabled={busy} onClick={() => setPublishDialogOpen(false)} />
            <div className="pricing-workbench__dialog-panel">
                <h2 id="pricing-publish-title">{t('pricing.dialog.title')}</h2>
                <p>{t('pricing.dialog.lead')}</p>
                <div className="pricing-workbench__publish-controls">
                    <div><span>{t('pricing.dialog.date')}</span><strong>{t('pricing.dialog.dateAuto', { date: new Date().toLocaleDateString(intlLocale, { timeZone: 'Asia/Tokyo' }) })}</strong></div>
                    <label>{t('pricing.dialog.time')}<input ref={publishTimeInput} type="time" step="60" value={publishTime} disabled={busy} onChange={(event) => setPublishTime(event.target.value)} /></label>
                </div>
                <details className="pricing-workbench__optional-memo"><summary>{t('pricing.memo.add')}</summary><label>{t('pricing.memo.publish')}<input maxLength={500} value={publishReason} disabled={busy} onChange={(event) => setPublishReason(event.target.value)} /></label></details>
                {state.error && <p role="alert" className="admin-message admin-message--error">{state.error}</p>}
                <div className="pricing-workbench__dialog-actions"><button type="button" className="admin-button--secondary" disabled={busy} onClick={() => { setPublishDialogOpen(false); publishButton.current?.focus(); }}>{t('common.cancel')}</button><button type="button" disabled={!canOpenPublish} onClick={() => void submitPublish()}>{t('pricing.actions.publish')}</button></div>
            </div>
        </div> : null}

        <details className="admin-panel pricing-workbench__secondary" open>
            <summary><strong>{t('pricing.tiers.title')}</strong><span>{t('pricing.tiers.open')}</span></summary>
            <p>{t('pricing.tiers.lead')}</p>
            <div className="pricing-workbench__tabs" aria-label={t('pricing.tiers.tabsAria')}>{pricingCategories.map((key) => <button type="button" key={key} aria-pressed={category === key} onClick={() => {
                setCategory(key);
                if (copyFrom === key) setCopyFrom(pricingCategories.find((candidate) => candidate !== key)!);
            }}>{t(pricingCategoryKeys[key])}</button>)}</div>
            <fieldset className="pricing-workbench__fieldset" disabled={!canEdit || busy}>
                <div className="pricing-workbench__category-state">
                    <div><strong>{t(pricingCategoryKeys[category])}</strong><span>{t('pricing.tiers.state', { calculation: currentCategory.enabled ? t('pricing.state.active') : t('pricing.state.inactive'), listing: currentCategory.is_public ? t('pricing.listing.listed') : t('pricing.listing.unlisted') })}</span></div>
                    <label className="pricing-workbench__check"><input type="checkbox" checked={currentCategory.enabled} onChange={(event) => setConfiguration({ ...configuration, categories: { ...configuration.categories, [category]: { ...currentCategory, enabled: event.target.checked } } })} />{t('pricing.tiers.calculate')}</label>
                </div>
                <section className="pricing-workbench__baseline-editor" aria-labelledby={`baseline-heading-${category}`}>
                    <div className="pricing-workbench__baseline-heading">
                        <div><span>{t('pricing.baseline.parent')}</span><h3 id={`baseline-heading-${category}`}>{t('pricing.baseline.heading', { metal: st(metal.name), label: baselineLabel })}</h3></div>
                        <dl className="pricing-workbench__baseline-summary">
                            <div><dt>{t('pricing.label.autoPrice')}</dt><dd><PriceNumber value={baselineAuto} /></dd></div>
                            <div><dt>{t('pricing.label.manualPrice')}</dt><dd><PriceNumber value={currentCategory.baseline.manual_price} /></dd></div>
                            <div><dt>{t('pricing.label.priceSource')}</dt><dd>{currentCategory.baseline.mode === 'manual' ? t('pricing.label.sourceManual') : t('pricing.label.sourceAuto')}</dd></div>
                            <div className="is-primary"><dt>{t('pricing.label.plannedPrice')}</dt><dd><PriceNumber value={baselineCandidate} prominent /></dd></div>
                            <div><dt>{t('pricing.label.listingState')}</dt><dd>{currentCategory.is_public ? t('pricing.listing.listed') : t('pricing.listing.unlisted')}</dd></div>
                        </dl>
                    </div>
                    {metal.external_fetch_status === 'failed' ? <p className="admin-message admin-message--error" role="alert"><strong>{t('pricing.fetch.strong')}</strong> {acquisitionNotice(metal.external_price !== null, t)}</p> : null}
                    <div className="pricing-workbench__baseline-tools"><button type="button" className="admin-button--ghost" disabled={!canEdit || busy} onClick={() => void retrieveExternal()}>{fetchState.busy ? t('pricing.fetch.busy') : t('pricing.fetch.button')}</button><StatusMessage state={fetchState} /></div>
                    <div className="pricing-workbench__baseline-fields">
                        <div className="pricing-workbench__fixed-source">
                            {category === 'business' ? <><span>{t('pricing.label.xSource')}</span><strong>{t('pricing.baseline.xFixed')}</strong></> :
                                <label>{t('pricing.label.xSource')}<select value={currentCategory.baseline.x_source ?? 'external'} onChange={(event) => setConfiguration({ ...configuration, categories: { ...configuration.categories, [category]: { ...currentCategory, baseline: { ...currentCategory.baseline, x_source: event.target.value as 'external' | 'business_auto' } } } })}>
                                    <option value="external">{t('pricing.baseline.xExternal')}</option>
                                    <option value="business_auto">{t('pricing.baseline.xBusinessAutoOption')}</option>
                                </select></label>}
                            {currentCategory.baseline.x_source === 'business_auto' ? <small>{t('pricing.baseline.xBusinessAuto')}</small> : null}
                            <PriceNumber value={tierBaselineReference(metal.external_price, configuration, category)} />
                        </div>
                        <label>{t('pricing.label.coefficient')}<input type="text" inputMode="decimal" value={currentCategory.baseline.coefficient} onChange={(event) => setConfiguration({ ...configuration, categories: { ...configuration.categories, [category]: { ...currentCategory, baseline: { ...currentCategory.baseline, coefficient: event.target.value } } } })} /></label>
                        <label>{t('pricing.label.adjustment')}<input type="text" value={currentCategory.baseline.adjustment} onChange={(event) => setConfiguration({ ...configuration, categories: { ...configuration.categories, [category]: { ...currentCategory, baseline: { ...currentCategory.baseline, adjustment: event.target.value } } } })} /></label>
                        <div className={`pricing-workbench__price-choice${currentCategory.baseline.mode === 'auto' ? ' is-selected' : ''}`}><span>{t('pricing.label.autoPrice')}</span><PriceNumber value={baselineAuto} prominent={currentCategory.baseline.mode === 'auto'} /></div>
                        <label>{t('pricing.label.manualPriceInput')}<input type="number" min="0" step="1" value={currentCategory.baseline.manual_price ?? ''} onChange={(event) => setConfiguration({ ...configuration, categories: { ...configuration.categories, [category]: { ...currentCategory, baseline: { ...currentCategory.baseline, manual_price: event.target.value === '' ? null : Number(event.target.value) } } } })} /></label>
                        <div className={`pricing-workbench__price-choice${currentCategory.baseline.mode === 'manual' ? ' is-selected' : ''}`}><span>{t('pricing.label.manualPrice')}</span><PriceNumber value={currentCategory.baseline.manual_price} prominent={currentCategory.baseline.mode === 'manual'} /></div>
                        <fieldset className="pricing-workbench__source-choice"><legend>{t('pricing.label.priceSource')}</legend>
                            <label className={`pricing-workbench__check${currentCategory.baseline.mode === 'auto' ? ' is-selected' : ''}`}><input type="radio" name={`base-mode-${category}`} checked={currentCategory.baseline.mode === 'auto'} onChange={() => setConfiguration({ ...configuration, categories: { ...configuration.categories, [category]: { ...currentCategory, baseline: { ...currentCategory.baseline, mode: 'auto' } } } })} />{t('pricing.label.publishAuto')}</label>
                            <label className={`pricing-workbench__check${currentCategory.baseline.mode === 'manual' ? ' is-selected' : ''}`}><input type="radio" name={`base-mode-${category}`} checked={currentCategory.baseline.mode === 'manual'} disabled={currentCategory.baseline.manual_price === null || !Number.isSafeInteger(currentCategory.baseline.manual_price) || currentCategory.baseline.manual_price < 0} onChange={() => setConfiguration({ ...configuration, categories: { ...configuration.categories, [category]: { ...currentCategory, baseline: { ...currentCategory.baseline, mode: 'manual' } } } })} />{t('pricing.label.publishManual')}</label>
                            {(currentCategory.baseline.manual_price === null || !Number.isSafeInteger(currentCategory.baseline.manual_price) || currentCategory.baseline.manual_price < 0) ? <small>{t('pricing.label.manualRequired')}</small> : null}
                        </fieldset>
                        <div className="pricing-workbench__preview pricing-workbench__public-candidate"><span>{t('pricing.label.plannedPriceNow')}</span><PriceNumber value={baselineCandidate} prominent /></div>
                        <label className="pricing-workbench__check pricing-workbench__public-flag"><input type="checkbox" checked={currentCategory.is_public} onChange={(event) => setConfiguration({ ...configuration, categories: { ...configuration.categories, [category]: { ...currentCategory, is_public: event.target.checked } } })} />{t('pricing.baseline.listFlag')}</label>
                    </div>
                    <p className="admin-panel__foot">{t('pricing.baseline.foot')}</p>
                </section>
            </fieldset>
            <details className="pricing-workbench__copy-panel">
                <summary>{t('pricing.copy.summary')}</summary>
                <div className="pricing-workbench__copy">
                    <label>{t('pricing.copy.from')}<select value={copyFrom} onChange={(event) => setCopyFrom(event.target.value as PricingCategory)}>{pricingCategories.filter((key) => key !== category).map((key) => <option key={key} value={key}>{t(pricingCategoryKeys[key])}</option>)}</select></label>
                    <label className="pricing-workbench__check"><input type="checkbox" checked={copyManualPrices} onChange={(event) => setCopyManualPrices(event.target.checked)} />{t('pricing.copy.withManual')}</label>
                    <button type="button" className="admin-button--ghost" disabled={!canEdit || busy || copyFrom === category} onClick={copyCategory}>{t('pricing.copy.button')}</button>
                </div>
                <p className="admin-panel__foot">{t('pricing.copy.foot')}</p>
            </details>
            <fieldset className="pricing-workbench__fieldset" disabled={!canEdit || busy}>
                <div className="pricing-workbench__grade-heading"><span>{t('pricing.grade.child')}</span><h3>{t('pricing.grade.heading', { metal: st(metal.name), category: t(pricingCategoryKeys[category]) })}</h3><p>{t('pricing.grade.lead', { baseline: baselineLabel })}</p></div>
                <div className="pricing-workbench__row-head" aria-hidden="true"><span>{t('pricing.grade.colGrade')}</span><span>{t('pricing.label.autoPrice')}</span><span>{t('pricing.label.manualPrice')}</span><span>{t('pricing.label.priceSource')}</span><span>{t('pricing.label.plannedPrice')}</span><span>{t('pricing.grade.colListing')}</span></div>
                <div className="pricing-workbench__rows">{currentCategory.items.map((row, index) => {
                    const selectedBaseline = currentCategory.baseline.mode === 'manual' ? currentCategory.baseline.manual_price : baselinePreview;
                    const reference = row.x_source === 'kuka'
                        ? selectedBaseline === null ? null : String(selectedBaseline)
                        : metal.external_price;
                    const calculated = previewBaseline(reference, row);
                    return <details className={`pricing-workbench__row${!same(row, metal.draft.categories[category].items.find((item) => item.key === row.key)) ? ' is-changed' : ''}`} key={row.key}>
                        <summary><span className="pricing-workbench__row-name" data-label={t('pricing.grade.colGrade')}>{row.display_name || t('pricing.grade.newName')}</span><span data-label={t('pricing.label.autoPrice')}><PriceNumber value={calculated} /></span><span data-label={t('pricing.label.manualPrice')}><PriceNumber value={row.manual_price} /></span><span className="pricing-workbench__source-badge" data-label={t('pricing.label.priceSource')}>{row.value_mode === 'manual' ? t('pricing.label.sourceManual') : t('pricing.label.sourceAuto')}</span><span className="pricing-workbench__candidate" data-label={t('pricing.label.plannedPrice')}><PriceNumber value={row.value_mode === 'manual' ? row.manual_price : calculated} prominent /></span><span className={`pricing-workbench__listing${row.is_published ? ' is-listed' : ''}`} data-label={t('pricing.label.listingState')}>{row.is_published ? t('pricing.listing.listed') : t('pricing.listing.unlisted')}</span></summary>
                        <div className="pricing-workbench__row-fields">
                        <label>{t('pricing.grade.name')}<input type="text" maxLength={255} value={row.display_name} placeholder={t('pricing.grade.namePlaceholder')} onChange={(event) => updateRow(index, { display_name: event.target.value })} /></label>
                        <label>{t('pricing.grade.note')}<input type="text" maxLength={500} value={row.note ?? ''} onChange={(event) => updateRow(index, { note: event.target.value })} /></label>
                        <label>{t('pricing.label.xSource')}<select value={row.x_source} onChange={(event) => updateRow(index, { x_source: event.target.value as PricingRow['x_source'] })}><option value="external">{t('pricing.label.externalPrice')}</option><option value="kuka">{t('pricing.label.kukaBase')}</option></select></label>
                        <label>{t('pricing.label.coefficient')}<input type="text" inputMode="decimal" value={row.coefficient} onChange={(event) => updateRow(index, { coefficient: event.target.value })} /></label>
                        <label>{t('pricing.label.adjustment')}<input type="text" inputMode="text" value={row.adjustment} onChange={(event) => updateRow(index, { adjustment: event.target.value })} /></label>
                        <div className={`pricing-workbench__price-choice${row.value_mode === 'calculated' ? ' is-selected' : ''}`}><span>{t('pricing.label.autoPrice')}</span><PriceNumber value={calculated} prominent={row.value_mode === 'calculated'} /></div>
                        <label>{t('pricing.label.manualPriceInput')}<input type="number" min="0" step="1" value={row.manual_price ?? ''} onChange={(event) => updateRow(index, { manual_price: event.target.value === '' ? null : Number(event.target.value) })} /></label>
                        <div className={`pricing-workbench__price-choice${row.value_mode === 'manual' ? ' is-selected' : ''}`}><span>{t('pricing.label.manualPrice')}</span><PriceNumber value={row.manual_price} prominent={row.value_mode === 'manual'} /></div>
                        <fieldset className="pricing-workbench__source-choice"><legend>{t('pricing.label.priceSource')}</legend>
                            <label className={`pricing-workbench__check${row.value_mode === 'calculated' ? ' is-selected' : ''}`}><input type="radio" name={`price-source-${category}-${row.key}`} checked={row.value_mode === 'calculated'} onChange={() => updateRow(index, { value_mode: 'calculated' })} />{t('pricing.label.publishAuto')}</label>
                            <label className={`pricing-workbench__check${row.value_mode === 'manual' ? ' is-selected' : ''}`}><input type="radio" name={`price-source-${category}-${row.key}`} checked={row.value_mode === 'manual'} disabled={row.manual_price === null || !Number.isSafeInteger(row.manual_price) || row.manual_price < 0} onChange={() => updateRow(index, { value_mode: 'manual' })} />{t('pricing.label.publishManual')}</label>
                            {(row.manual_price === null || !Number.isSafeInteger(row.manual_price) || row.manual_price < 0) ? <small>{t('pricing.label.manualRequired')}</small> : null}
                        </fieldset>
                        <div className="pricing-workbench__preview pricing-workbench__public-candidate"><span>{t('pricing.label.plannedPriceNow')}</span><PriceNumber value={row.value_mode === 'manual' ? row.manual_price : calculated} prominent /></div>
                        <label className="pricing-workbench__check pricing-workbench__public-flag"><input type="checkbox" checked={row.is_published} onChange={(event) => updateRow(index, { is_published: event.target.checked })} />{t('pricing.grade.listFlag')}</label>
                        <div className="pricing-workbench__row-actions"><button type="button" className="admin-button--ghost" disabled={index === 0} aria-label={t('pricing.grade.moveUpAria', { name: row.display_name || t('pricing.grade.unnamed') })} onClick={() => moveRow(index, -1)}>{t('pricing.grade.moveUp')}</button><button type="button" className="admin-button--ghost" disabled={index === currentCategory.items.length - 1} aria-label={t('pricing.grade.moveDownAria', { name: row.display_name || t('pricing.grade.unnamed') })} onClick={() => moveRow(index, 1)}>{t('pricing.grade.moveDown')}</button>
                            <button type="button" className="admin-button--ghost" onClick={() => {
                                if (!window.confirm(t('pricing.confirm.deleteGrade', { name: row.display_name || t('pricing.grade.thisGrade') }))) return;
                                setConfiguration({ ...configuration, categories: { ...configuration.categories, [category]: { ...currentCategory, items: currentCategory.items.filter((_, position) => position !== index).map((item, position) => ({ ...item, sort_order: position })) } } });
                            }}>{t('pricing.grade.delete')}</button></div>
                        </div>
                    </details>;
                })}</div>
                {!currentCategory.items.length ? <p>{t('pricing.grade.empty')}</p> : null}
                <button type="button" className="admin-button--ghost" onClick={() => setConfiguration({ ...configuration, categories: { ...configuration.categories, [category]: { ...currentCategory, items: [...currentCategory.items, { key: crypto.randomUUID(), display_name: '', note: '', x_source: 'external', coefficient: '', adjustment: '0', value_mode: 'calculated', manual_price: null, is_published: false, sort_order: currentCategory.items.length }] } } })}>{t('pricing.grade.add')}</button>
            </fieldset>
            <p className="admin-panel__foot">{t('pricing.tiers.foot')}</p>
        </details>

        <details className="admin-panel pricing-workbench__secondary" aria-busy={historyBusy}>
            <summary><strong>{t('pricing.history.title')}</strong><span>{t('pricing.history.open')}</span></summary>
            <p>{t('pricing.history.lead')}</p>
            <form className="pricing-workbench__filters" onSubmit={(event) => {
                event.preventDefault();
                if (filters.from && filters.to && filters.from > filters.to) { setHistoryError(t('pricing.error.dateRange')); return; }
                setAppliedFilters({ ...filters, page: 1 });
            }}>
                <label>{t('pricing.history.from')}<input type="date" value={filters.from} onChange={(event) => setFilters({ ...filters, from: event.target.value })} /></label>
                <label>{t('pricing.history.to')}<input type="date" value={filters.to} onChange={(event) => setFilters({ ...filters, to: event.target.value })} /></label>
                <button type="submit" disabled={historyBusy}>{t('pricing.history.filter')}</button>
            </form>
            {historyError && <p role="alert" className="admin-message admin-message--error">{historyError}</p>}
            {historyBusy ? <p role="status">{t('pricing.history.loading')}</p> : history ? <>
                <p>{t('pricing.history.pageStatus', { total: history.total, page: history.current_page, lastPage: history.last_page })}</p>
                {!history.data.length ? <p>{t('pricing.history.empty')}</p> : null}
                {history.data.map((run) => <details className="pricing-workbench__history" key={run.id}>
                    <summary><span>{dateLabel(run.display_at, intlLocale)}</span><span>{run.mode === 'scheduled' ? t('pricing.history.modeScheduled') : run.mode === 'republish' ? t('pricing.history.modeRepublish') : t('pricing.history.modeManual')}</span>{Object.entries(run.metals).map(([code, item]) => <span key={code}>{code} <PriceNumber value={item.public_base} /></span>)}<span>{t('pricing.history.detail')}</span></summary>
                    <RunDetail run={run} />
                    <button type="button" className="admin-button--ghost" disabled={!canPublish || dirty || scheduleDirty || busy} onClick={() => void submitPublish(run.id)}>{t('pricing.history.republish')}</button>
                </details>)}
                <div className="admin-actions"><button type="button" className="admin-button--ghost" disabled={history.current_page <= 1 || historyBusy} onClick={() => setAppliedFilters({ ...appliedFilters, page: history.current_page - 1 })}>{t('pricing.history.prevPage')}</button><button type="button" className="admin-button--ghost" disabled={history.current_page >= history.last_page || historyBusy} onClick={() => setAppliedFilters({ ...appliedFilters, page: history.current_page + 1 })}>{t('pricing.history.nextPage')}</button></div>
            </> : null}
        </details>
    </div>;
}
