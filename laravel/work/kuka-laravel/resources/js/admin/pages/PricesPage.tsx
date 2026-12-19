import { useEffect, useMemo, useState } from 'react';
import {
    AdminSession,
    MetalPrices,
    PurityRow,
    SavePricesPayload,
    errorMessage,
    fetchMetals,
    publishPrices,
    saveDraft,
    saveMetalVisibility,
} from '../api';
import { PageHeader } from '../components/PageHeader';
import { StatusMessage, initialSubmitState } from '../components/StatusMessage';
import { calculatePreview, formatPrice, trimDecimal } from '../lib/price';

type Draft = {
    price_source: MetalPrices['price_source'];
    reference_price: string;
    reason: string;
    rows: PurityRow[];
};

function toDraft(metal: MetalPrices): Draft {
    return {
        price_source: metal.price_source,
        reference_price: trimDecimal(metal.manual_price),
        reason: '',
        rows: metal.purities.map((purity) => ({ ...purity, coefficient: trimDecimal(purity.coefficient) })),
    };
}

/** decimal(18,4) の "-398.0000" を "-398" に。符号は残す。 */
function formatDiff(value: string): string {
    const number = Number(value);

    return Number.isFinite(number) ? `${number > 0 ? '+' : ''}${number.toLocaleString('ja-JP')}` : value;
}

/** 計算に使われる基準価格。田中を選んでいれば取得値、手入力なら入力欄の値。 */
function effectiveReference(metal: MetalPrices, draft: Draft): string {
    return draft.price_source === 'manual' ? draft.reference_price : trimDecimal(metal.external_price);
}

function toPayload(metal: MetalPrices, draft: Draft): SavePricesPayload {
    return {
        version: metal.version,
        reason: draft.reason,
        price_source: draft.price_source,
        reference_price: draft.reference_price,
        items: draft.rows.map((row) => ({
            id: row.id,
            display_name: row.display_name,
            note: row.note,
            coefficient: row.coefficient,
            adjustment: row.adjustment,
            is_published: row.is_published,
            is_representative: row.is_representative,
        })),
    };
}

export function PricesPage({ session }: { session: AdminSession }) {
    const [metals, setMetals] = useState<MetalPrices[] | null>(null);
    const [selected, setSelected] = useState(0);
    const [draft, setDraft] = useState<Draft | null>(null);
    const [state, setState] = useState(initialSubmitState);
    const [loadError, setLoadError] = useState('');
    // 公開サイトに出す金属と並び順。取得は止めないので、切っても価格は裏で更新され続ける。
    const [visibility, setVisibility] = useState<{ code: string; name: string; is_public: boolean }[]>([]);
    const [visibilityState, setVisibilityState] = useState(initialSubmitState);

    const canEdit = session.permissions.includes('prices.edit');
    const canPublish = session.permissions.includes('prices.publish');
    const metal = metals?.[selected] ?? null;

    useEffect(() => {
        let active = true;
        fetchMetals()
            .then((data) => {
                if (!active) return;
                setMetals(data);
                setVisibility(data.map((row) => ({ code: row.code, name: row.name, is_public: row.is_public })));
                if (data.length > 0) setDraft(toDraft(data[0]));
            })
            .catch((error) => active && setLoadError(errorMessage(error, '価格を読み込めませんでした。')));

        return () => {
            active = false;
        };
    }, []);

    const dirty = useMemo(() => {
        if (metal === null || draft === null) return false;
        const original = toDraft(metal);

        return JSON.stringify({ ...original, reason: '' }) !== JSON.stringify({ ...draft, reason: '' });
    }, [metal, draft]);

    /** 配列の2要素を入れ替える。並び順の上下ボタン用。 */
    function swap<T>(list: T[], from: number, to: number): T[] {
        const next = [...list];
        [next[from], next[to]] = [next[to], next[from]];

        return next;
    }

    async function submitVisibility() {
        setVisibilityState({ busy: true, success: '', error: '' });
        try {
            const saved = await saveMetalVisibility(visibility.map(({ code, is_public }) => ({ code, is_public })));
            setVisibility(saved.map((row) => ({ code: row.code, name: row.name, is_public: row.is_public })));
            // 並び順が変わるので価格側も読み直す。選択中の金属は取り直した一覧から探す。
            const refreshed = await fetchMetals();
            const keep = metals?.[selected]?.code ?? null;
            const nextIndex = Math.max(0, refreshed.findIndex((row) => row.code === keep));
            setMetals(refreshed);
            setSelected(nextIndex);
            setDraft(refreshed.length > 0 ? toDraft(refreshed[nextIndex]) : null);
            setVisibilityState({ busy: false, success: '公開する金属と並び順を保存しました。', error: '' });
        } catch (error) {
            setVisibilityState({ busy: false, success: '', error: errorMessage(error, '保存できませんでした。') });
        }
    }

    function selectMetal(index: number) {
        if (metals === null) return;
        if (dirty && !window.confirm('未保存の変更があります。破棄して切り替えますか。')) return;
        setSelected(index);
        setDraft(toDraft(metals[index]));
        setState(initialSubmitState);
    }

    function updateRow(id: number, patch: Partial<PurityRow>) {
        setDraft((current) => current === null ? current : {
            ...current,
            rows: current.rows.map((row) => (row.id === id
                ? { ...row, ...patch }
                : patch.is_representative === true ? { ...row, is_representative: false } : row)),
        });
    }

    async function submit(publish: boolean) {
        if (metal === null || draft === null) return;
        if (draft.reason.trim() === '') {
            setState({ busy: false, error: '変更理由を入力してください。あとから履歴で追えるようにするためです。', success: '' });

            return;
        }
        setState({ busy: true, error: '', success: '' });

        try {
            const saved = publish
                ? await publishPrices(metal.code, toPayload(metal, draft))
                : await saveDraft(metal.code, toPayload(metal, draft));
            setMetals((current) => current?.map((item) => (item.id === saved.id ? saved : item)) ?? current);
            // 下書き保存のあとはそのまま公開する流れが多いので、理由は残す。公開まで済んだら消す。
            setDraft({ ...toDraft(saved), reason: publish ? '' : draft.reason });
            setState({ busy: false, error: '', success: publish ? '公開しました。公開サイトに反映されます。' : '下書きを保存しました。公開サイトはまだ変わりません。' });
        } catch (error) {
            setState({ busy: false, error: errorMessage(error, '保存できませんでした。'), success: '' });
        }
    }

    if (loadError !== '') {
        return (
            <>
                <PageHeader title="価格管理" description="買取参考価格の下書きと公開を行います。" />
                <section className="admin-panel"><p className="admin-message admin-message--error" role="alert">{loadError}</p></section>
            </>
        );
    }

    if (metals === null || metal === null || draft === null) {
        return (
            <>
                <PageHeader title="価格管理" description="買取参考価格の下書きと公開を行います。" />
                <p className="admin-loading" role="status">価格を読み込んでいます…</p>
            </>
        );
    }

    const publishedCount = draft.rows.filter((row) => row.is_published).length;

    return (
        <>
            <PageHeader
                title="価格管理"
                description="参考価格と品位ごとの係数を決めると、表示価格はサーバー側で計算されます。公開するまで公開サイトは変わりません。"
                status={metal.has_unpublished_changes || dirty
                    ? <span className="admin-status admin-status--pending">未公開の変更あり</span>
                    : <span className="admin-status admin-status--ready">公開済み</span>}
            />

            <div className="admin-metalTabs" role="tablist" aria-label="金属の切り替え">
                {metals.map((item, index) => (
                    <button
                        type="button"
                        role="tab"
                        key={item.id}
                        aria-selected={index === selected}
                        className={`admin-metalTab${index === selected ? ' is-active' : ''}`}
                        style={{ '--metal-accent': item.accent } as React.CSSProperties}
                        onClick={() => selectMetal(index)}
                    >
                        <span className="admin-metalTab__symbol" aria-hidden="true">{item.symbol}</span>
                        <span className="admin-metalTab__body">
                            <strong>{item.name}</strong>
                            <span>{item.has_unpublished_changes ? '未公開の変更あり' : '公開済み'}</span>
                        </span>
                    </button>
                ))}
            </div>

            <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>公開サイトに出す金属</h2>
                    <p>
                        チェックを外すと公開サイトに出なくなります。価格の取得は続くので、戻したときはその時点の最新価格が出ます。
                        上下ボタンで公開サイトでの並び順を変えられます。
                    </p>
                </div>
                <ul className="admin-visibility">
                    {visibility.map((item, index) => (
                        <li key={item.code} className={item.is_public ? '' : 'is-hidden'}>
                            <label>
                                <input
                                    type="checkbox"
                                    checked={item.is_public}
                                    disabled={!canPublish || visibilityState.busy}
                                    onChange={(event) => setVisibility((current) =>
                                        current.map((row, rowIndex) => rowIndex === index
                                            ? { ...row, is_public: event.target.checked }
                                            : row))}
                                />
                                <strong>{item.name}</strong>
                                <span>{item.is_public ? '公開中' : '非表示'}</span>
                            </label>
                            <div className="admin-visibility__order">
                                <button type="button" aria-label={`${item.name}を上へ`} disabled={index === 0 || !canPublish || visibilityState.busy}
                                    onClick={() => setVisibility((current) => swap(current, index, index - 1))}>↑</button>
                                <button type="button" aria-label={`${item.name}を下へ`} disabled={index === visibility.length - 1 || !canPublish || visibilityState.busy}
                                    onClick={() => setVisibility((current) => swap(current, index, index + 1))}>↓</button>
                            </div>
                        </li>
                    ))}
                </ul>
                <StatusMessage state={visibilityState} />
                <div className="admin-actions">
                    <button type="button" disabled={!canPublish || visibilityState.busy} onClick={() => void submitVisibility()}>
                        {visibilityState.busy ? '保存しています…' : '公開する金属を保存する'}
                    </button>
                </div>
                {visibility.every((row) => !row.is_public) && (
                    <p className="admin-panel__foot admin-panel__foot--warn">
                        すべて非表示にすると、公開サイトの相場情報に価格が1件も出なくなります。
                    </p>
                )}
                {!canPublish && <p className="admin-panel__foot">変更には <code>prices.publish</code> 権限が必要です。</p>}
            </section>

            <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>{metal.name}の参考価格</h2>
                    <p>
                        選んだ参照元の価格を基準に、すべての品位が計算されます。
                        {metal.published_at !== null && `　最終公開：${new Date(metal.published_at).toLocaleString('ja-JP')}`}
                    </p>
                </div>
                <div className="admin-sourcePick" role="radiogroup" aria-label="参照元">
                    <label className={`admin-sourceCard${draft.price_source === metal.external_source ? ' is-active' : ''}${metal.external_source === null ? ' is-disabled' : ''}`}>
                        <input
                            type="radio"
                            name="price-source"
                            checked={draft.price_source === metal.external_source}
                            disabled={!canEdit || metal.external_source === null}
                            onChange={() => metal.external_source !== null && setDraft({ ...draft, price_source: metal.external_source })}
                        />
                        <span className="admin-sourceCard__body">
                            <strong>{metal.external_label ?? '外部の相場'}</strong>
                            <span className="admin-sourceCard__value">
                                {metal.external_price === null ? '未取得' : `${Number(metal.external_price).toLocaleString('ja-JP')} ${metal.unit}`}
                            </span>
                            <span className="admin-sourceCard__note">
                                {metal.external_source === null
                                    ? 'この金属に使える外部の相場がありません'
                                    : metal.last_fetch === null
                                        ? 'まだ取得していません'
                                        : `${metal.last_fetch.source_date ?? '—'} 時点${metal.last_fetch.purchase_diff ? `（前日比 ${formatDiff(metal.last_fetch.purchase_diff)}）` : ''}・${metal.external_source === 'apre' ? '平日11:45' : '平日9:30'}に自動取得`}
                            </span>
                        </span>
                    </label>

                    <label className={`admin-sourceCard${draft.price_source === 'manual' ? ' is-active' : ''}`}>
                        <input
                            type="radio"
                            name="price-source"
                            checked={draft.price_source === 'manual'}
                            disabled={!canEdit}
                            onChange={() => setDraft({ ...draft, price_source: 'manual' })}
                        />
                        <span className="admin-sourceCard__body">
                            <strong>手入力</strong>
                            <input
                                type="text"
                                inputMode="decimal"
                                className="is-number"
                                value={draft.reference_price}
                                disabled={!canEdit}
                                aria-label={`${metal.name}の手入力の参考価格`}
                                onChange={(event) => setDraft({ ...draft, reference_price: event.target.value, price_source: 'manual' })}
                            />
                            <span className="admin-sourceCard__note">外部の相場を使わない場合に使います。</span>
                        </span>
                    </label>
                </div>

                {metal.last_fetch !== null && metal.last_fetch.status !== 'success' && (
                    <p className="admin-panel__foot">
                        直近の取得：<strong>{metal.last_fetch.status === 'failed' ? '失敗' : '見送り'}</strong>
                        {metal.last_fetch.message !== null && `　${metal.last_fetch.message}`}
                    </p>
                )}
            </section>

            <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>品位ごとの設定</h2>
                    <p>表示価格 ＝ 参考価格 × 係数 ＋ 調整額（小数は切り捨て）。公開中の {publishedCount} 件が公開サイトに出ます。</p>
                </div>

                <div className="admin-tableWrap">
                    <table className="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">品位</th>
                                <th scope="col">表示名</th>
                                <th scope="col" className="is-number">係数</th>
                                <th scope="col" className="is-number">調整額</th>
                                <th scope="col" className="is-number">表示価格</th>
                                <th scope="col" className="is-number">公開中</th>
                                <th scope="col">公開</th>
                                <th scope="col">代表</th>
                            </tr>
                        </thead>
                        <tbody>
                            {draft.rows.map((row) => {
                                const preview = calculatePreview(effectiveReference(metal, draft), row.coefficient, row.adjustment);
                                const changed = row.published_price !== null && preview !== null && preview !== row.published_price;

                                return (
                                    <tr key={row.id} className={row.is_published ? '' : 'is-muted'}>
                                        <th scope="row"><code>{row.code}</code></th>
                                        <td>
                                            <input
                                                type="text"
                                                value={row.display_name}
                                                disabled={!canEdit}
                                                aria-label={`${row.code} の表示名`}
                                                onChange={(event) => updateRow(row.id, { display_name: event.target.value })}
                                            />
                                        </td>
                                        <td className="is-number">
                                            <input
                                                type="text"
                                                inputMode="decimal"
                                                className="is-number"
                                                value={row.coefficient}
                                                disabled={!canEdit}
                                                aria-label={`${row.code} の係数`}
                                                onChange={(event) => updateRow(row.id, { coefficient: event.target.value })}
                                            />
                                        </td>
                                        <td className="is-number">
                                            <input
                                                type="text"
                                                inputMode="numeric"
                                                className="is-number"
                                                value={row.adjustment}
                                                disabled={!canEdit}
                                                aria-label={`${row.code} の調整額`}
                                                onChange={(event) => updateRow(row.id, { adjustment: event.target.value })}
                                            />
                                        </td>
                                        <td className={`is-number admin-table__result${preview === null ? ' is-invalid' : ''}`}>
                                            {preview === null ? '入力を確認' : formatPrice(preview)}
                                        </td>
                                        <td className="is-number admin-table__published">
                                            {formatPrice(row.published_price)}
                                            {changed && <span className="admin-table__delta">変更</span>}
                                        </td>
                                        <td>
                                            <input
                                                type="checkbox"
                                                checked={row.is_published}
                                                disabled={!canEdit}
                                                aria-label={`${row.code} を公開する`}
                                                onChange={(event) => updateRow(row.id, { is_published: event.target.checked })}
                                            />
                                        </td>
                                        <td>
                                            <input
                                                type="radio"
                                                name="representative"
                                                checked={row.is_representative}
                                                disabled={!canEdit || !row.is_published}
                                                aria-label={`${row.code} を代表品位にする`}
                                                onChange={() => updateRow(row.id, { is_representative: true })}
                                            />
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </section>

            <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>保存</h2>
                    <p>変更理由は操作履歴に残ります。下書き保存では公開サイトは変わりません。</p>
                </div>
                <div className="admin-form admin-form--compact">
                    <label>
                        変更理由
                        <input
                            type="text"
                            value={draft.reason}
                            disabled={!canEdit}
                            placeholder="例：相場更新（2026-08-26）"
                            onChange={(event) => setDraft({ ...draft, reason: event.target.value })}
                        />
                    </label>
                    <StatusMessage state={state} />
                    <div className="admin-actions">
                        <button
                            type="button"
                            className="admin-button--secondary"
                            disabled={!canEdit || state.busy}
                            onClick={() => void submit(false)}
                        >
                            {state.busy ? '保存中…' : '下書き保存'}
                        </button>
                        <button type="button" disabled={!canPublish || state.busy} onClick={() => void submit(true)}>
                            {state.busy ? '公開中…' : '公開する'}
                        </button>
                    </div>
                    {!canPublish && <p className="admin-panel__foot">公開には <code>prices.publish</code> 権限が必要です。下書きの保存までは行えます。</p>}
                </div>
            </section>
        </>
    );
}
