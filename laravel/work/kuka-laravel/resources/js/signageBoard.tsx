import React from 'react';
export type Locale = 'ja' | 'en' | 'zh' | 'ko';
export type Category = 'general' | 'business' | 'sales';
export type Scene = { category: Category; locale: Locale };
export type Metal = { code: string; updatedAt: string; grades: { name: string; price: number }[] };
export type Translation = { categories: Record<Category, string>; metals: Record<string, { name: string; unit: string }>; grade: string; price: string; updated: string; disclaimer: string };
export type Data = { categories: Record<Category, Metal[]>; translations: Record<Locale, Translation> };
const locales: Locale[] = ['ja', 'en', 'zh', 'ko'];
const categories: Category[] = ['general', 'business', 'sales'];
const languageNames = { ja: '日本語', en: 'English', zh: '中文', ko: '한국어' };
const categoryEnglish = { general: 'PERSONAL PURCHASE', business: 'BUSINESS PURCHASE', sales: 'RETAIL SALES' };
const symbols: Record<string, string> = { GOLD: 'Au', SILVER: 'Ag', PLATINUM: 'Pt', PALLADIUM: 'Pd' };
const statusText = {
    ja: { offline: '更新を確認できていません。表示価格の更新日時をご確認ください。', reference: '公開済み参考価格', removed: '一部の価格区分が非公開のため、表示対象から除外しています。' },
    en: { offline: 'Unable to check for updates. Please check the price update time.', reference: 'Published reference prices', removed: 'Unavailable price categories are excluded from the display.' },
    zh: { offline: '暂时无法确认更新。请查看价格更新时间。', reference: '已公布的参考价格', removed: '未公布的价格类别已从显示列表中排除。' },
    ko: { offline: '업데이트를 확인할 수 없습니다. 가격 업데이트 시각을 확인해 주세요.', reference: '공개된 참고 가격', removed: '공개되지 않은 가격 유형은 표시에서 제외됩니다.' },
};
const storageKey = 'kuka.signage.v1';
const sceneKey = (scene: Scene) => scene.category + ':' + scene.locale;
function settings(): { scenes: Scene[]; seconds: number } {
    try {
        const saved = JSON.parse(localStorage.getItem(storageKey) || '{}');
        const seen = new Set<string>();
        const scenes = Array.isArray(saved.scenes) ? saved.scenes.filter((s: Scene) => {
            if (!s || !categories.includes(s.category) || !locales.includes(s.locale) || seen.has(sceneKey(s))) return false;
            seen.add(sceneKey(s)); return true;
        }).slice(0, 12).map((s: Scene) => ({ category: s.category, locale: s.locale })) : [];
        return { scenes, seconds: Number.isInteger(saved.seconds) && saved.seconds >= 10 && saved.seconds <= 300 ? saved.seconds : 30 };
    } catch { return { scenes: [], seconds: 30 }; }
}
export function isData(value: unknown): value is Data {
    const d = value as Data;
    return !!d && categories.every(c => Array.isArray(d.categories?.[c]) && d.categories[c].every(m =>
        typeof m.code === 'string' && typeof m.updatedAt === 'string' && Number.isFinite(Date.parse(m.updatedAt)) &&
        Array.isArray(m.grades) && m.grades.every(g => typeof g.name === 'string' && Number.isSafeInteger(g.price) && g.price >= 0))) &&
        locales.every(l => !!d.translations?.[l] && categories.every(c => typeof d.translations[l].categories?.[c] === 'string') &&
        Object.values(d.categories).flat().every(m => typeof d.translations[l].metals?.[m.code]?.name === 'string' && typeof d.translations[l].metals[m.code].unit === 'string'));
}
function date(value: string, locale: Locale) {
    return new Intl.DateTimeFormat(locale, { timeZone: 'Asia/Tokyo', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hour12: false }).format(new Date(value));
}

export function SignageBoard({data,scene,index,total,size,offline,removed}: {data: Data;scene: Scene;index:number;total:number;size:{width:number;height:number};offline:boolean;removed:boolean}) {
        const t = data.translations[scene.locale];
        const metals = data.categories[scene.category];
        const portrait = size.height > size.width;
        const width = portrait ? 1080 : 1920;
        const height = portrait ? 1920 : 1080;
        const scale = Math.min(size.width / width, size.height / height);
        const timestamps = [...new Set(metals.map(m => m.updatedAt))].sort((a,b) => Date.parse(a) - Date.parse(b));
        const updated = timestamps.length === 1 ? date(timestamps[0], scene.locale) : date(timestamps[0], scene.locale) + ' — ' + date(timestamps[timestamps.length - 1], scene.locale);
        return (            <main className={'sg-board ' + (portrait ? 'is-portrait' : 'is-landscape')} style={{ width, height, transform: 'translate(-50%, -50%) scale(' + scale + ')' }} data-category={scene.category} data-locale={scene.locale}>
                <header className="sg-board-header">
                    <div className="sg-brand"><img src="/images/brand/kuka-footer-logo.png" alt="KUKA" /><div><span>Kuka Precious Metals Japan</span><p>PRECIOUS METALS · PRICE BOARD</p></div></div>
                    <div className="sg-publication"><span>{t.updated} · JST</span><time>{updated}</time></div>
                    <div className="sg-board-title"><div><p>{categoryEnglish[scene.category]}</p><h1>{t.categories[scene.category]}</h1></div><span className="sg-language">{languageNames[scene.locale]}<small>{String(index % total + 1).padStart(2,'0')} / {String(total).padStart(2,'0')}</small></span></div>
                </header>
                <div className="sg-metals" style={{ '--metal-count': metals.length } as React.CSSProperties}>
                    {metals.map((metal, mi) => <section className={'sg-metal ' + (metal.code === 'GOLD' ? 'is-gold' : '')} key={metal.code} style={{ '--rows': metal.grades.length } as React.CSSProperties}>
                        <header className="sg-metal-header"><span className="sg-symbol">{symbols[metal.code] ?? metal.code}</span><div><p>{metal.code}</p><h2>{t.metals[metal.code].name}</h2></div><span className="sg-metal-number">{String(mi + 1).padStart(2, '0')}</span></header>
                        <div className="sg-table-head"><span>{t.grade}</span><span>{t.metals[metal.code].unit}</span></div>
                        <dl className="sg-grade-list">{metal.grades.map((grade, gi) => <div className="sg-grade" key={gi}><dt>{grade.name}</dt><dd>{new Intl.NumberFormat('en-US').format(grade.price)}</dd></div>)}</dl>
                        {timestamps.length > 1 && <time className="sg-metal-time">{date(metal.updatedAt, scene.locale)}</time>}
                    </section>)}
                </div>
                <footer className="sg-board-footer"><div className="sg-disclaimer"><span>{statusText[scene.locale].reference}</span><p>{t.disclaimer}</p></div><div className="sg-footer-brand">KUKA<span>PRECIOUS METALS JAPAN</span></div>
                    {(offline || removed) && <p role="status" className="sg-warning">{offline ? statusText[scene.locale].offline : statusText[scene.locale].removed}</p>}
                </footer>
            </main>
        );
}
