import { useCallback, useEffect, useState } from 'react';
import {
    CalendarDay,
    CalendarMonth,
    DayInput,
    errorMessage,
    fetchCalendar,
    saveBusinessDay,
    saveWeeklyClosures,
} from '../api';
import { PageHeader } from '../components/PageHeader';
import { StatusMessage, initialSubmitState } from '../components/StatusMessage';
import { type MessageKey, type Translate, useI18n } from '../i18n';

/** 日の扱いコード → 辞書のキー。表示名そのものは locales/areas/content.ts の calendar.type.* にある。 */
const TYPE_KEYS: Record<string, MessageKey> = {
    default: 'calendar.type.default', closed: 'calendar.type.closed', open: 'calendar.type.open', special: 'calendar.type.special',
};

/**
 * 曜日番号（0 = 日曜）→ 辞書のキー。日本語の値はサーバーの BusinessCalendar::WEEKDAYS と同じ文字にしてある。
 * 番号が 0〜6 から外れたときだけ、サーバーが返した表記をそのまま出す。
 */
const WEEKDAY_KEYS: MessageKey[] = [
    'calendar.weekday.sun', 'calendar.weekday.mon', 'calendar.weekday.tue', 'calendar.weekday.wed',
    'calendar.weekday.thu', 'calendar.weekday.fri', 'calendar.weekday.sat',
];

function weekdayText(index: number, fallback: string, t: Translate): string {
    return index in WEEKDAY_KEYS ? t(WEEKDAY_KEYS[index]) : fallback;
}

/** 英語表示用の月見出し（"November 2026"）。日本語はサーバーの label（2026年11月）をそのまま使う。 */
function monthHeading(month: string, intlLocale: string): string {
    const [year, index] = month.split('-').map(Number);

    return new Date(year, index - 1, 1).toLocaleDateString(intlLocale, { year: 'numeric', month: 'long' });
}

function shiftMonth(month: string, delta: number): string {
    const [year, index] = month.split('-').map(Number);
    const date = new Date(year, index - 1 + delta, 1);

    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
}

/** 月初の曜日ぶんだけ空セルを入れて、日曜始まりのマス目に揃える */
function leadingBlanks(days: CalendarDay[]): number[] {
    return days.length === 0 ? [] : Array.from({ length: days[0].weekday }, (_, index) => index);
}

export function CalendarPage() {
    const { t, st, locale, intlLocale } = useI18n();
    const [month, setMonth] = useState<string>(() => {
        const now = new Date();

        return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
    });
    const [calendar, setCalendar] = useState<CalendarMonth | null>(null);
    const [weekdays, setWeekdays] = useState<string[]>([]);
    const [today, setToday] = useState('');
    const [notice, setNotice] = useState('');
    const [businessHours, setBusinessHours] = useState('');
    const [selected, setSelected] = useState<CalendarDay | null>(null);
    const [form, setForm] = useState<DayInput>({ type: 'closed', note: '', open_time: null, close_time: null });
    const [state, setState] = useState(initialSubmitState);
    const [loading, setLoading] = useState(true);

    const load = useCallback(async () => {
        setLoading(true);
        try {
            const result = await fetchCalendar(month);
            setCalendar(result.data);
            setWeekdays(result.meta.weekdays);
            setToday(result.meta.today);
            setNotice(result.meta.calendar_notice);
            setBusinessHours(result.meta.business_hours);
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('calendar.loadFailed')), success: '' });
        } finally {
            setLoading(false);
        }
    }, [month]);

    useEffect(() => {
        void load();
    }, [load]);

    function openDay(day: CalendarDay) {
        setSelected(day);
        setForm({
            type: day.type ?? (day.is_weekly_closed ? 'open' : 'closed'),
            note: day.is_exception ? day.note : '',
            open_time: day.open_time,
            close_time: day.close_time,
        });
        setState(initialSubmitState);
    }

    function toggleWeekday(index: number) {
        if (calendar === null) return;
        const next = calendar.closed_weekdays.includes(index)
            ? calendar.closed_weekdays.filter((value) => value !== index)
            : [...calendar.closed_weekdays, index].sort();
        setCalendar({ ...calendar, closed_weekdays: next });
    }

    async function saveWeekly() {
        if (calendar === null) return;
        setState({ busy: true, error: '', success: '' });
        try {
            await saveWeeklyClosures(calendar.closed_weekdays, notice);
            await load();
            setState({ busy: false, error: '', success: t('calendar.weekly.saved') });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('calendar.weekly.saveFailed')), success: '' });
        }
    }

    async function saveDay() {
        if (selected === null) return;
        setState({ busy: true, error: '', success: '' });
        try {
            const updated = await saveBusinessDay(selected.date, form);
            setCalendar(updated);
            setSelected(updated.days.find((day) => day.date === selected.date) ?? null);
            setState({ busy: false, error: '', success: t('calendar.day.saved') });
        } catch (caught) {
            setState({ busy: false, error: errorMessage(caught, t('calendar.day.saveFailed')), success: '' });
        }
    }

    if (loading && calendar === null) {
        return (
            <>
                <PageHeader title={t('nav.calendar.label')} description={t('calendar.loadingDescription')} />
                <p className="admin-loading" role="status">{t('calendar.loading')}</p>
            </>
        );
    }

    const exceptions = calendar?.days.filter((day) => day.is_exception) ?? [];
    // 月の見出し。日本語はサーバーが返す表記のまま、英語だけ表示用に組み立てる。
    const monthLabel = calendar === null || locale === 'ja' ? calendar?.label : monthHeading(calendar.month, intlLocale);

    return (
        <>
            <PageHeader
                title={t('nav.calendar.label')}
                description={t('calendar.description')}
            />

            <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>{t('calendar.weekly.title')}</h2>
                    <p>{t('calendar.weekly.lead')}{businessHours !== '' ? t('calendar.weekly.hours', { hours: businessHours }) : null}</p>
                </div>

                <div className="admin-weekdayPick">
                    {weekdays.map((label, index) => (
                        <label key={label} className={`admin-weekdayPick__item${calendar?.closed_weekdays.includes(index) ? ' is-closed' : ''}`}>
                            <input
                                type="checkbox"
                                checked={calendar?.closed_weekdays.includes(index) ?? false}
                                onChange={() => toggleWeekday(index)}
                            />
                            <span>{weekdayText(index, label, t)}</span>
                        </label>
                    ))}
                </div>

                <div className="admin-form admin-form--compact">
                    <label>
                        {t('calendar.weekly.noticeLabel')}
                        <input type="text" value={notice} placeholder={t('calendar.weekly.noticePlaceholder')} onChange={(event) => setNotice(event.target.value)} />
                    </label>
                    <div className="admin-actions">
                        <button type="button" disabled={state.busy} onClick={() => void saveWeekly()}>{t('calendar.weekly.save')}</button>
                    </div>
                </div>
            </section>

            <section className="admin-panel">
                <div className="admin-panel__heading admin-panel__heading--row">
                    <div>
                        <h2>{monthLabel}</h2>
                        <p>{t('calendar.month.lead')}</p>
                    </div>
                    <div className="admin-monthNav">
                        <button type="button" className="admin-button--secondary" onClick={() => setMonth(shiftMonth(month, -1))}>{t('calendar.month.previous')}</button>
                        <button type="button" className="admin-button--secondary" onClick={() => setMonth(shiftMonth(month, 1))}>{t('calendar.month.next')}</button>
                    </div>
                </div>

                <div className="admin-calendar" role="grid" aria-label={t('calendar.month.gridAria', { month: monthLabel ?? '' })}>
                    {weekdays.map((label, index) => (
                        <div key={label} className={`admin-calendar__head${index === 0 ? ' is-sunday' : ''}${index === 6 ? ' is-saturday' : ''}`}>{weekdayText(index, label, t)}</div>
                    ))}
                    {leadingBlanks(calendar?.days ?? []).map((key) => <div key={`blank-${key}`} className="admin-calendar__blank" />)}
                    {calendar?.days.map((day) => (
                        <button
                            type="button"
                            key={day.date}
                            className={[
                                'admin-calendar__day',
                                day.is_closed ? 'is-closed' : '',
                                day.is_exception ? 'is-exception' : '',
                                day.type === 'special' ? 'is-special' : '',
                                day.date === today ? 'is-today' : '',
                                selected?.date === day.date ? 'is-selected' : '',
                            ].filter(Boolean).join(' ')}
                            onClick={() => openDay(day)}
                        >
                            <span className="admin-calendar__number">{day.day}</span>
                            {day.is_closed ? <span className="admin-calendar__mark">{t('calendar.mark.closed')}</span> : null}
                            {day.type === 'special' ? <span className="admin-calendar__mark is-special">{t('calendar.mark.special')}</span> : null}
                            {day.type === 'open' ? <span className="admin-calendar__mark is-open">{t('calendar.mark.open')}</span> : null}
                            {day.note !== '' && <span className="admin-calendar__note">{st(day.note)}</span>}
                        </button>
                    ))}
                </div>

                <p className="admin-panel__foot">
                    <span className="admin-legend"><i className="is-closed" />{t(TYPE_KEYS.closed)}</span>
                    <span className="admin-legend"><i className="is-special" />{t(TYPE_KEYS.special)}</span>
                    <span className="admin-legend"><i className="is-open" />{t(TYPE_KEYS.open)}</span>
                    <span className="admin-legend"><i className="is-today" />{t('calendar.legend.today')}</span>
                </p>
            </section>

            {selected !== null && (
                <section className="admin-panel">
                    <div className="admin-panel__heading">
                        <h2>{new Date(selected.date).toLocaleDateString(intlLocale, { month: 'long', day: 'numeric', weekday: 'short' })}</h2>
                        <p>
                            {selected.is_weekly_closed ? t('calendar.day.weeklyClosed') : t('calendar.day.normallyOpen')}
                            {selected.is_exception ? t('calendar.day.hasException') : null}
                        </p>
                    </div>

                    <div className="admin-form admin-form--compact">
                        <label>
                            {t('calendar.day.typeLabel')}
                            <select value={form.type} onChange={(event) => setForm({ ...form, type: event.target.value as DayInput['type'] })}>
                                <option value="default">{t('calendar.typeOption.default')}</option>
                                <option value="closed">{t(TYPE_KEYS.closed)}</option>
                                <option value="open">{t('calendar.typeOption.open')}</option>
                                <option value="special">{t(TYPE_KEYS.special)}</option>
                            </select>
                        </label>

                        {form.type === 'special' ? (
                            <div className="admin-timeRange">
                                <label>{t('calendar.day.openTime')}<input type="time" value={form.open_time ?? ''} onChange={(event) => setForm({ ...form, open_time: event.target.value })} /></label>
                                <label>{t('calendar.day.closeTime')}<input type="time" value={form.close_time ?? ''} onChange={(event) => setForm({ ...form, close_time: event.target.value })} /></label>
                            </div>
                        ) : null}

                        {form.type !== 'default' ? (
                            <label>
                                {t('calendar.day.reasonLabel')}
                                <input type="text" value={form.note} placeholder={t('calendar.day.reasonPlaceholder')} onChange={(event) => setForm({ ...form, note: event.target.value })} />
                            </label>
                        ) : null}

                        <StatusMessage state={state} />
                        <div className="admin-actions">
                            <button type="button" className="admin-button--secondary" onClick={() => setSelected(null)}>{t('common.close')}</button>
                            <button type="button" disabled={state.busy} onClick={() => void saveDay()}>{state.busy ? t('calendar.day.saving') : t('calendar.day.save')}</button>
                        </div>
                    </div>
                </section>
            )}

            <section className="admin-panel">
                <div className="admin-panel__heading">
                    <h2>{t('calendar.exceptions.title')}</h2>
                    <p>{t('calendar.exceptions.lead')}{exceptions.length === 0 ? t('calendar.exceptions.none') : null}</p>
                </div>

                {exceptions.length > 0 && (
                    <div className="admin-tableWrap">
                        <table className="admin-table">
                            <thead>
                                <tr>
                                    <th scope="col">{t('calendar.exceptions.date')}</th>
                                    <th scope="col">{t('calendar.exceptions.type')}</th>
                                    <th scope="col">{t('calendar.exceptions.hours')}</th>
                                    <th scope="col">{t('calendar.exceptions.reason')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {exceptions.map((day) => (
                                    <tr key={day.date}>
                                        <th scope="row" className="admin-table__nowrap">{t('calendar.exceptions.dateWithWeekday', { date: day.date, weekday: weekdayText(day.weekday, day.weekday_label, t) })}</th>
                                        <td>{t(TYPE_KEYS[day.type ?? 'default'])}</td>
                                        <td>{day.open_time === null ? '—' : t('calendar.exceptions.timeRange', { open: day.open_time, close: day.close_time ?? '' })}</td>
                                        <td>{day.note === '' ? '—' : st(day.note)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>
        </>
    );
}
