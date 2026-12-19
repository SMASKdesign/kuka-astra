import React, { useCallback, useEffect, useRef, useState } from 'react';
import { SignageBoard } from './signageBoard';
import { SignageDevices } from './admin/components/SignageDevices';
import { createPortal } from 'react-dom';
import { useI18n } from './admin/i18n';
import { PageHeader } from './admin/components/PageHeader';
import { signageCopy } from './admin/locales/areas/signage';
import '../css/signage.css';

type Locale = 'ja' | 'en' | 'zh' | 'ko';
type Category = 'general' | 'business' | 'sales';
type Scene = { category: Category; locale: Locale };
type Metal = { code: string; updatedAt: string; grades: { name: string; price: number }[] };
type Translation = { categories: Record<Category, string>; metals: Record<string, { name: string; unit: string }>; grade: string; price: string; updated: string; disclaimer: string };
type Data = { categories: Record<Category, Metal[]>; translations: Record<Locale, Translation> };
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
function isData(value: unknown): value is Data {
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
export default function SignagePage() {
    const { locale } = useI18n();
    const ui = signageCopy[locale];
    const categoryNames = ui.categories;
    const [initial] = useState(settings);
    const [scenes, setScenes] = useState<Scene[]>(initial.scenes);
    const [seconds, setSeconds] = useState(initial.seconds);
    const [duration, setDuration] = useState(String(initial.seconds));
    const validDuration = /^\d+$/.test(duration) && Number(duration) >= 10 && Number(duration) <= 300;
    const [data, setData] = useState<Data | null>(null);
    const [running, setRunning] = useState(false);
    const [index, setIndex] = useState(0);
    const [offline, setOffline] = useState(false);
    const [authFailed, setAuthFailed] = useState(false);
    const [loading, setLoading] = useState(true);
    const [message, setMessage] = useState<'storage' | 'fullscreen' | 'unavailable' | ''>('');
    const [size, setSize] = useState({ width: window.innerWidth, height: window.innerHeight });
    const [playerHost] = useState(() => {
        const host = document.createElement('div');
        host.className = 'kuka-signage sg-host'; host.hidden = true;
        return host;
    });
    const request = useRef<AbortController | null>(null);
    const stopped = useRef(false);
    const alive = useRef(false);
    const ownedFullscreen = useRef(false);
    const startAttempt = useRef(0);
    const stopButton = useRef<HTMLButtonElement>(null);
    const startButton = useRef<HTMLButtonElement>(null);
    const accessHeading = useRef<HTMLHeadingElement>(null);

    const refresh = useCallback(async () => {
        if (!alive.current || request.current || stopped.current) return;
        const controller = new AbortController(); request.current = controller;
        const current = () => alive.current && request.current === controller;
        const timeout = window.setTimeout(() => controller.abort(), 15000);
        try {
            const response = await fetch('/signage/prices/data', { credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store', signal: controller.signal, redirect: 'error' });
            if (!current()) return;
            if (response.status === 401 || response.status === 403) {
                stopped.current = true; ++startAttempt.current;
                setAuthFailed(true); setData(null); setRunning(false); return;
            }
            if (!response.ok) throw new Error('Price read failed');
            const next: unknown = await response.json();
            if (!isData(next)) throw new Error('Invalid published price data');
            if (current()) { setData(next); setOffline(false); }
        } catch { if (current()) setOffline(true); }
        finally { clearTimeout(timeout); if (current()) { request.current = null; setLoading(false); } }
    }, []);
    const stop = useCallback(() => {
        ++startAttempt.current; setRunning(false);
        if (document.fullscreenElement === playerHost) void document.exitFullscreen().catch(() => {});
    }, [playerHost]);

    useEffect(() => {
        alive.current = true; document.body.appendChild(playerHost);
        const resize = () => setSize({ width: window.innerWidth, height: window.innerHeight });
        const pageHide = () => {
            stop(); request.current?.abort(); request.current = null; setData(null); setLoading(true);
        };
        const pageShow = (event: PageTransitionEvent) => { if (event.persisted) { stop(); void refresh(); } };
        window.addEventListener('resize', resize);
        window.addEventListener('pagehide', pageHide);
        window.addEventListener('pageshow', pageShow);
        return () => {
            alive.current = false; ++startAttempt.current;
            request.current?.abort(); request.current = null;
            if (document.fullscreenElement === playerHost) void document.exitFullscreen().catch(() => {});
            window.removeEventListener('resize', resize);
            window.removeEventListener('pagehide', pageHide);
            window.removeEventListener('pageshow', pageShow);
            playerHost.remove();
        };
    }, [playerHost, refresh, stop]);
    useEffect(() => {
        if (authFailed) return;
        void refresh();
        const poll = window.setInterval(() => void refresh(), 60000);
        const visible = () => { if (!document.hidden) void refresh(); };
        document.addEventListener('visibilitychange', visible);
        return () => { clearInterval(poll); document.removeEventListener('visibilitychange', visible); };
    }, [authFailed, refresh]);
    useEffect(() => {
        try { localStorage.setItem(storageKey, JSON.stringify({ scenes, seconds })); }
        catch { setMessage('storage'); }
    }, [scenes, seconds]);
    const playable = scenes.filter(s => (data?.categories[s.category]?.length ?? 0) > 0);
    const playlistSignature = playable.map(sceneKey).join('|');
    useEffect(() => {
        if (!running || playable.length < 2) return;
        const timer = window.setInterval(() => setIndex(i => (i + 1) % playable.length), seconds * 1000);
        return () => clearInterval(timer);
    }, [running, playlistSignature, seconds]);
    useEffect(() => {
        if (running && !playable.length) { stop(); setMessage('unavailable'); }
    }, [running, playlistSignature, stop]);
    const scene = playable[index % Math.max(1, playable.length)];
    useEffect(() => {
        if (!running) { playerHost.hidden = true; return; }
        playerHost.hidden = false;
        const root = document.getElementById('admin-app')!;
        const previous = { inert: root.inert, hidden: root.getAttribute('aria-hidden'), display: root.style.display, overflow: document.body.style.overflow };
        root.inert = true; root.style.display = 'none'; document.body.style.overflow = 'hidden';
        stopButton.current?.focus(); root.setAttribute('aria-hidden', 'true');
        const keydown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') { event.preventDefault(); stop(); }
            if (event.key === 'Tab') { event.preventDefault(); stopButton.current?.focus(); }
        };
        const fullscreen = () => {
            if (document.fullscreenElement === playerHost) ownedFullscreen.current = true;
            else if (ownedFullscreen.current) { ownedFullscreen.current = false; stop(); }
        };
        document.addEventListener('keydown', keydown);
        document.addEventListener('fullscreenchange', fullscreen);
        fullscreen();
        return () => {
            document.removeEventListener('keydown', keydown);
            document.removeEventListener('fullscreenchange', fullscreen);
            ownedFullscreen.current = false;
            root.inert = previous.inert; root.style.display = previous.display;
            if (previous.hidden === null) root.removeAttribute('aria-hidden'); else root.setAttribute('aria-hidden', previous.hidden);
            document.body.style.overflow = previous.overflow; playerHost.hidden = true;
            const restoreFocus = () => {
                if (alive.current && playerHost.hidden) (accessHeading.current ?? startButton.current)?.focus();
            };
            // Browser fullscreen exit may restore its own focus after React's cleanup.
            if (document.fullscreenElement === playerHost) {
                void document.exitFullscreen().catch(() => {}).finally(() => requestAnimationFrame(restoreFocus));
            } else requestAnimationFrame(restoreFocus);
        };
    }, [running, playerHost, stop]);
    useEffect(() => { if (authFailed) accessHeading.current?.focus(); }, [authFailed]);
    function toggle(s: Scene) {
        setScenes(current => current.some(x => sceneKey(x) === sceneKey(s)) ? current.filter(x => sceneKey(x) !== sceneKey(s)) : [...current, s]); setIndex(0);
    }
    function move(from: number, to: number) {
        if (to < 0 || to >= scenes.length) return;
        setScenes(current => { const next = [...current]; [next[from], next[to]] = [next[to], next[from]]; return next; }); setIndex(0);
    }
    async function start() {
        if (!playable.length || !data || !validDuration || authFailed) return;
        const attempt = ++startAttempt.current;
        setIndex(0); setMessage(''); playerHost.hidden = false; setRunning(true);
        try {
            if (!document.fullscreenElement) {
                if (!playerHost.requestFullscreen) throw new Error('Unavailable');
                await playerHost.requestFullscreen();
            }
            if (document.fullscreenElement === playerHost) ownedFullscreen.current = true;
            if ((!alive.current || attempt !== startAttempt.current) && document.fullscreenElement === playerHost) await document.exitFullscreen();
        } catch { if (alive.current && attempt === startAttempt.current) setMessage('fullscreen'); }
    }
    if (authFailed) return <section className="admin-panel admin-signage" role="alert"><h2 ref={accessHeading} tabIndex={-1}>{ui.authTitle}</h2><p>{ui.authBody}</p><a href="/admin/login">{ui.login}</a></section>;
    const player = running && data && scene ? createPortal(<div className="sg-player" lang={scene.locale} role="dialog" aria-modal="true" aria-label={ui.title}>
            <div className="sg-player-tools"><button ref={stopButton} onClick={stop}>{ui.stop}</button>{message && <span role="status">{ui[message]}</span>}</div>
            <SignageBoard data={data} scene={scene} index={index} total={playable.length} size={size} offline={offline} removed={playable.length < scenes.length} />
        </div>, playerHost) : null;
    return <>{player}<div className="admin-signage">
        <PageHeader title={ui.title} description={ui.intro} />
        <SignageDevices scenes={scenes} seconds={seconds} valid={validDuration && !!data} onLoad={config => { setScenes(config.scenes); setSeconds(config.seconds); setDuration(String(config.seconds)); setIndex(0); }}>
        <div className="admin-signage-grid">
            <section className="admin-panel"><div className="admin-panel__heading"><h2>{ui.selectTitle}</h2><p>{ui.selectHelp}</p></div>
                {loading && <p role="status">{ui.loading}</p>}
                {offline && <p className="admin-signage-warning" role="status">{ui.offline} {!data && ui.emptyPrice} <button className="admin-button admin-button--secondary" onClick={() => void refresh()}>{ui.retry}</button></p>}
                <div className="admin-signage-choices">{categories.map(category => <fieldset key={category}><legend>{categoryNames[category]}</legend><div className="admin-signage-languages">{locales.map(language => {
                    const selected = scenes.some(s => s.category === category && s.locale === language);
                    const available = (data?.categories[category]?.length ?? 0) > 0;
                    return <label className={selected ? 'is-selected' : ''} key={language}><input type="checkbox" checked={selected} disabled={!available} onChange={() => toggle({ category, locale: language })} /><span>{languageNames[language]}</span><small>{language.toUpperCase()}</small></label>;
                })}</div>{data && !data.categories[category].length && <p>{ui.noPublication}</p>}</fieldset>)}</div>
            </section>
            <section className="admin-panel"><div className="admin-panel__heading"><h2>{ui.orderTitle}</h2><p>{ui.orderHelp}</p></div>
                {!scenes.length ? <p className="admin-signage-empty">{ui.emptySelection}</p> : <ol className="admin-signage-playlist">{scenes.map((s,i) => <li key={sceneKey(s)}><span className="admin-signage-order">{i+1}</span><div><strong>{categoryNames[s.category]}</strong><small>{languageNames[s.locale]}{!data?.categories[s.category].length && ' · '+ui.unavailable}</small></div><div className="admin-signage-order-actions"><button aria-label={ui.up(i+1)} disabled={i===0} onClick={() => move(i,i-1)}>↑</button><button aria-label={ui.down(i+1)} disabled={i===scenes.length-1} onClick={() => move(i,i+1)}>↓</button><button aria-label={ui.remove(i+1)} onClick={() => toggle(s)}>×</button></div></li>)}</ol>}
                <div className="admin-form"><label className="admin-signage-duration">{ui.duration}<input type="number" min="10" max="300" step="1" value={duration} aria-invalid={!validDuration} aria-describedby="signage-duration-help" onChange={e => {
                    const text = e.target.value; setDuration(text);
                    if (/^\d+$/.test(text) && Number(text) >= 10 && Number(text) <= 300) setSeconds(Number(text));
                }} /><small id="signage-duration-help">{ui.durationHelp}</small></label></div>
                {!validDuration && <p role="alert" className="admin-signage-warning">{ui.invalidDuration}</p>}
                <div className="admin-signage-preview"><p>{ui.previewHelp}</p><button className="admin-button admin-button--secondary admin-signage-start" ref={startButton} disabled={!playable.length || !data || !validDuration} onClick={() => void start()}>{ui.start}</button></div>
                <p className="admin-panel__foot">{ui.readOnly}</p>
                {message && <p role="status" className="admin-signage-warning">{ui[message]}</p>}
            </section>
        </div>
        </SignageDevices>
    </div></>;
}
