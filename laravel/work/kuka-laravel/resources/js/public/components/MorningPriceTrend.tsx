import type { Locale, Metal, MorningPrice } from '../types';
import { morningTrendCopy, morningTrendGeometry } from '../morningPriceTrend';

export default function MorningPriceTrend({ metal, days, locale }: { metal: Metal; days: MorningPrice[]; locale: Locale }) {
    const graph = morningTrendGeometry(days);
    const copy = morningTrendCopy[locale];
    const fillId = `prices-morning-${metal.id}`;
    return (
        <div className="prices-daily-trend">
            <figure className="home-daily-trend" aria-label={`${metal.name} ${copy[0]}`}>
                <figcaption>{copy[1].replace('{count}', String(graph.days.length))}</figcaption>
                {graph.days.length === 0 ? <p className="home-daily-trend__empty">{copy[4]}</p> : <>
                    <div className="home-daily-trend__plot" aria-hidden="true">
                        <svg viewBox="0 0 100 40" preserveAspectRatio="none" focusable="false">
                            {graph.line && <>
                                <defs><linearGradient id={fillId} x1="0" y1="0" x2="0" y2="1"><stop offset="0" stopColor={metal.accent} stopOpacity=".3" /><stop offset="1" stopColor={metal.accent} stopOpacity=".025" /></linearGradient></defs>
                                <polygon style={{ fill: `url(#${fillId})` }} points={graph.area} />
                                <polyline points={graph.line} />
                            </>}
                        </svg>
                    </div>
                    <div className="home-daily-trend__accessible">
                        <table><caption>{metal.name} {copy[0]}</caption><thead><tr><th scope="col">{copy[2]}</th><th scope="col">{copy[3]}（{metal.unit}）</th></tr></thead>
                            <tbody>{graph.days.map(day => <tr key={day.date}><th scope="row">{day.date}</th><td>{day.price.toLocaleString(locale === 'zh' ? 'zh-CN' : locale)}</td></tr>)}</tbody>
                        </table>
                    </div>
                </>}
            </figure>
        </div>
    );
}
