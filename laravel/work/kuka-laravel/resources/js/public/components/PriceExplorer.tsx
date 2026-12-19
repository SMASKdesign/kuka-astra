import PriceActions from './PriceActions';
import MorningPriceTrend from './MorningPriceTrend';
import { type CSSProperties, useState } from 'react';
import type { Locale, Metal, PricesFixture } from '../types';

const metalCardIconPaths: Record<Metal['code'], string> = {
    GOLD: '/images/icons/metal/Kuka_icon_Gold_Au_adjusted.webp',
    SILVER: '/images/icons/metal/Kuka_icon_Silver_Ag_adjusted.webp',
    PLATINUM: '/images/icons/metal/Kuka_icon_Platinum_Pt_adjusted.webp',
    PALLADIUM: '/images/icons/metal/Kuka_icon_Palladium_Pd_adjusted.webp',
};

function format(template: string, values: Record<string, string | number>) {
    return Object.entries(values).reduce((result, [key, value]) => result.replaceAll(`{${key}}`, String(value)), template);
}

function numberLocale(locale: Locale) {
    return locale === 'zh' ? 'zh-CN' : locale;
}

function activeGrades(metal: Metal) {
    return [...metal.grades]
        .filter((grade) => grade.is_active)
        .sort((left, right) => left.sort_order - right.sort_order);
}

/**
 * 更新日時。価格種別の説明文の下に置く（代表指示・2026-09-04）。
 * 値が無いときは何も出さない。
 */
function UpdatedAt({ prices, locale, className = '' }: { prices: PricesFixture; locale: Locale; className?: string }) {
    if (prices.meta.updatedAt === '') {
        return null;
    }

    const jaDate = locale === 'ja'
        ? prices.meta.updatedAt.match(/^(\d{4})-(\d{2})-(\d{2}) (\d{2}:\d{2})$/)
        : null;
    const updatedText = jaDate
        ? `${jaDate[1]}年${Number(jaDate[2])}月${Number(jaDate[3])}日 ${jaDate[4]} 更新`
        : `${prices.copy.actions.updated}：${prices.meta.updatedAt}`;

    return (
        <p className={`prices-intro__updated ${className}${jaDate ? ' has-ja-mobile-date' : ''}`}>
            <span aria-hidden="true">◷</span>
            <span className="prices-updated-default">{updatedText}</span>
            {jaDate ? <span className="prices-updated-ja-mobile">{updatedText}</span> : null}
        </p>
    );
}

function MetalCard({ metal, prices, locale, open, onToggle, hasDetailTable }: {
    metal: Metal;
    prices: PricesFixture;
    locale: Locale;
    open: boolean;
    onToggle: () => void;
    hasDetailTable: boolean;
}) {
    const change = metal.change === null ? null : `${metal.change >= 0 ? '+' : ''}${metal.change.toLocaleString(numberLocale(locale))}`;
    const rising = (metal.change ?? 0) >= 0;
    const style = { '--prices-accent': metal.accent } as CSSProperties;

    return (
        <div className="prices-card" role="listitem" style={style} data-metal-code={metal.code} data-price-basis={metal.price_basis} data-open={open}>
            {metal.price_basis === 'kuka_baseline' ? <span className="sr-only">{prices.copy.cards.baseline_label}</span> : null}
            <button className="prices-card__toggle" type="button" aria-expanded={open} aria-controls={`prices-card-detail-${metal.code.toLowerCase()}`} onClick={onToggle}>
                <span className="prices-card__symbol" aria-hidden="true"><img src={metalCardIconPaths[metal.code]} alt="" width={1254} height={1254} /></span>
                <span className="prices-card__toggle-name"><strong>{metal.name}</strong><small>{metal.englishName}</small></span>
                <span className="prices-card__toggle-price">{metal.representative === null ? '—' : metal.representative.toLocaleString(numberLocale(locale))}<small>{metal.unit}</small></span>
                <span className="prices-card__toggle-indicator" aria-hidden="true" />
            </button>
            <div className="prices-card__details" id={`prices-card-detail-${metal.code.toLowerCase()}`}>
            <span className="prices-card__heading">
                <span className="prices-card__symbol" aria-hidden="true"><img src={metalCardIconPaths[metal.code]} alt="" width={1254} height={1254} /></span>
                <strong>{metal.name}</strong><small className="prices-metal-english">{metal.englishName}</small>
            </span>
            <span className="prices-card__grade">{metal.price_basis === 'kuka_baseline' ? prices.copy.cards.baseline_label : activeGrades(metal)[0]?.display_name ?? '—'}</span>
            <span className="prices-card__price">{metal.representative === null ? '—' : metal.representative.toLocaleString(numberLocale(locale))}<small>{metal.unit}</small></span>
            <span className={`prices-card__change${change === null ? '' : rising ? ' is-positive' : ' is-negative'}`}>
                    <small>{prices.copy.cards.change}</small>
                    {change === null ? '—' : <><span className="prices-card__arrow" aria-hidden="true">{rising ? '↗' : '↘'}</span>{change}{prices.copy.table.currency}</>}
            </span>
            <MorningPriceTrend metal={metal} days={metal.daily_trend ?? prices.daily_trends?.[metal.id] ?? []} locale={locale} />
            {hasDetailTable ? <a className="prices-card__detail-link" href={`#prices-grade-${metal.id}`}>{format(prices.copy.cards.detail_link, { metal: metal.name })}</a> : null}
            </div>
        </div>
    );
}

function MetalTable({ metal, prices, locale }: { metal: Metal; prices: PricesFixture; locale: Locale }) {
    const grades = activeGrades(metal);

    return (
        <section className="prices-grade-panel" aria-labelledby={`prices-grade-${metal.id}`}>
            <h2 id={`prices-grade-${metal.id}`}><span className={`prices-grade-panel__metal-icon prices-grade-panel__metal-icon--${metal.code.toLowerCase()}`} aria-hidden="true"><img src={metalCardIconPaths[metal.code]} alt="" width={1254} height={1254} /></span><span className="prices-grade-name">{metal.name} <small>{metal.englishName}</small></span><span className="prices-grade-print-name">{format(prices.copy.table.heading, { metal: metal.name })}<small>({metal.unit})</small></span></h2>
            <div className="prices-grade-table-wrap">
                <table className="prices-grade-table">
                    <caption className="sr-only">{format(prices.copy.table.caption, { metal: metal.name })}</caption>
                    {/* 備考は全行が空で意味を持っていなかったため列ごと外した（2026-09-04 代表指示）。
                        入力欄と DB の note は残してあるので、使うことになれば列を戻すだけでよい。 */}
                    <thead><tr><th scope="col">{prices.copy.table.grade}</th><th scope="col">{prices.copy.table.reference_price}</th><th scope="col" className="prices-col-change">{prices.copy.table.change}</th></tr></thead>
                    <tbody>
                        {grades.map((grade) => (
                            <tr key={grade.key ?? grade.code}>
                                <th scope="row">{grade.custom_name || grade.display_name.toLowerCase() === grade.code.toLowerCase() ? grade.display_name : <>{grade.code}<small> ({grade.display_name})</small></>}</th>
                                <td>{grade.price === null ? prices.copy.table.unavailable : `${grade.price.toLocaleString(numberLocale(locale))}${prices.copy.table.currency}`}</td>
                                <td className={`prices-col-change${grade.previous_change === null ? '' : (grade.previous_change < 0 ? ' is-negative' : ' is-positive')}`}>{grade.previous_change === null ? prices.copy.table.unavailable : `${grade.previous_change >= 0 ? '+' : ''}${grade.previous_change.toLocaleString(numberLocale(locale))}`}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </section>
    );
}

export default function PriceExplorer({ prices, locale }: { prices: PricesFixture; locale: Locale }) {
    const types = prices.price_types ?? [];
    const [activeType, setActiveType] = useState(prices.active_type ?? types[0]?.code ?? '');
    const [openMetal, setOpenMetal] = useState<Metal['code'] | null>(null);

    const typeTabs = types.length < 2 ? null : (
        <div className="prices-typeTabs" role="tablist" aria-label={prices.copy.type_group_label}>
            {types.map((type) => (
                <button
                    key={type.code}
                    type="button"
                    role="tab"
                    id={`prices-type-${type.code}`}
                    aria-controls="prices-selected-category"
                    aria-selected={type.code === activeType}
                    tabIndex={type.code === activeType ? 0 : -1}
                    className={`prices-typeTab${type.code === activeType ? ' is-active' : ''}`}
                    onClick={() => setActiveType(type.code)}
                    onKeyDown={(event) => {
                        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
                        event.preventDefault();
                        const index = types.findIndex((item) => item.code === type.code);
                        const next = event.key === 'Home' ? 0 : event.key === 'End' ? types.length - 1
                            : (index + (event.key === 'ArrowRight' ? 1 : -1) + types.length) % types.length;
                        setActiveType(types[next].code);
                        document.getElementById(`prices-type-${types[next].code}`)?.focus();
                    }}
                >
                    {type.label}
                </button>
            ))}
        </div>
    );
    const marketHeader = (
        <div className="prices-market-header">
            {typeTabs}
            <UpdatedAt prices={prices} locale={locale} className="prices-updated-screen" />
            <div className="prices-market-actions"><PriceActions prices={prices} /></div>
        </div>
    );
    const activeTypeInfo = types.find((type) => type.code === activeType) ?? null;
    const hasPrices = types.length === 0 || (activeTypeInfo?.has_data ?? false);
    const categoryMetals = activeTypeInfo?.category && prices.price_categories
        ? prices.price_categories[activeTypeInfo.category]
        : hasPrices ? prices.metals : [];

    return (
        <div className="prices-explorer">
            {marketHeader}
            {activeTypeInfo !== null && <p className="prices-type-description">{activeTypeInfo.description}</p>}
            <div className={`prices-card-grid prices-card-grid--count-${Math.min(categoryMetals.length, 4)}`} data-count={categoryMetals.length} role="list" aria-label={prices.copy.cards.group_label}>
                {categoryMetals.map((metal) => (
                    <MetalCard key={metal.id} metal={metal} prices={prices} locale={locale} open={openMetal === metal.code} onToggle={() => setOpenMetal(openMetal === metal.code ? null : metal.code)} hasDetailTable={categoryMetals.some((item) => item.id === metal.id)} />
                ))}
            </div>
            {categoryMetals.length === 0 ? <p className="prices-empty" role="status">{prices.copy.cards.empty}</p> : null}
            <p className="prices-market-disclaimer">{prices.meta.disclaimer}</p>
            <header className="prices-grade-heading"><h2>{prices.copy.table.section_title}</h2><p>{prices.copy.table.section_lead}</p></header>
            {categoryMetals.length > 0 ? (
                <div id="prices-selected-category" className="prices-grade-grid" role="tabpanel" aria-labelledby={activeTypeInfo ? `prices-type-${activeTypeInfo.code}` : undefined} aria-label={activeTypeInfo?.label}>
                    {categoryMetals.map((metal) => <MetalTable key={metal.id} metal={metal} prices={prices} locale={locale} />)}
                </div>
            ) : <div id="prices-selected-category" role="tabpanel" aria-labelledby={activeTypeInfo ? `prices-type-${activeTypeInfo.code}` : undefined} />}
        </div>
    );
}
