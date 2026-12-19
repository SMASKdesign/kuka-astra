import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { en } from './locales/en';
import { ja, type MessageKey } from './locales/ja';
import { serverMessageEn, serverMessageJa } from './locales/serverMessages';
import { serverTextEn } from './locales/serverText';

/**
 * 管理画面の表示言語（日本語 / English）。2026-11-10 追加。
 *
 * - 文言は locales/ja.ts と locales/en.ts に置き、画面からは t('キー') で引く。
 * - 選んだ言語はブラウザーに保存する（ログイン前の画面でも切り替えられるようにするため）。
 * - サーバーが返すメッセージ（入力エラーなど）はこの仕組みの対象外で、日本語のまま。
 */
export type AdminLocale = 'ja' | 'en';
export type { MessageKey };
export type Translate = (key: MessageKey, values?: Record<string, string | number>) => string;

export const LOCALES: { code: AdminLocale; label: string; short: string }[] = [
    { code: 'ja', label: '日本語', short: 'JA' },
    { code: 'en', label: 'English', short: 'EN' },
];

const STORAGE_KEY = 'kuka-admin-locale';
const PLACEHOLDER = /\{(\w+)\}/g;
const dictionaries: Record<AdminLocale, Record<MessageKey, string>> = { ja, en };

function storedLocale(): AdminLocale {
    try {
        const value = window.localStorage.getItem(STORAGE_KEY);
        if (value === 'ja' || value === 'en') return value;
    } catch {
        // 保存領域が使えないブラウザーでは、その場かぎりの切り替えになる。
    }

    return 'ja';
}

/**
 * いま選ばれている表示言語。api.ts の errorMessage() のように、React の外（フックが使えない場所）から
 * 参照するために、モジュールの中にも同じ値を持っておく。書き換えるのは I18nProvider だけ。
 */
let activeLocale: AdminLocale = storedLocale();

/**
 * サーバーが返したメッセージ（保存結果・入力エラーなど）を表示用に変える（locales/serverMessages.ts）。
 * 英語表示: 日本語の文を英語にする。
 * 日本語表示: Laravel 標準の英文エラー（"The 氏名 field is required."）だけを日本語にする。日本語の文はそのまま。
 * どちらも、対応が無い文は受け取ったまま返す。
 */
export function serverMessage(message: string): string {
    return activeLocale === 'en' ? serverMessageEn(message) : serverMessageJa(message);
}

function translate(locale: AdminLocale, key: MessageKey, values?: Record<string, string | number>): string {
    const template = dictionaries[locale][key] ?? ja[key] ?? key;
    if (values === undefined) return template;

    return template.replace(PLACEHOLDER, (match, name: string) => (name in values ? String(values[name]) : match));
}

/**
 * 日付・時刻・数字を toLocaleString などに渡すときのロケール。
 * 英語は年-月-日の順で出る en-CA にしている（11/10 が 11月10日か10月11日か迷わないように）。
 */
const INTL_LOCALES: Record<AdminLocale, string> = { ja: 'ja-JP', en: 'en-CA' };

/**
 * サーバーが日本語で返す決まった言葉（カテゴリ名・役割名・金属名など）を表示用に変える。
 * 日本語表示では受け取った文字列をそのまま返す。英語表示では locales/serverText.ts にあれば英語、無ければそのまま。
 */
export type ServerText = (text: string) => string;

const sameText: ServerText = (text) => text;
const englishServerText: ServerText = (text) => serverTextEn[text] ?? text;

type I18nValue = {
    locale: AdminLocale;
    intlLocale: string;
    setLocale: (locale: AdminLocale) => void;
    t: Translate;
    st: ServerText;
};

const I18nContext = createContext<I18nValue>({
    locale: 'ja',
    intlLocale: INTL_LOCALES.ja,
    setLocale: () => undefined,
    t: (key, values) => translate('ja', key, values),
    st: sameText,
});

export function I18nProvider({ children }: { children: ReactNode }) {
    const [locale, setLocaleState] = useState<AdminLocale>(storedLocale);

    const setLocale = useCallback((next: AdminLocale) => {
        activeLocale = next;
        setLocaleState(next);
        try {
            window.localStorage.setItem(STORAGE_KEY, next);
        } catch {
            // 上と同じ。保存できなくても表示は切り替える。
        }
    }, []);

    const value = useMemo<I18nValue>(() => ({
        locale,
        intlLocale: INTL_LOCALES[locale],
        setLocale,
        t: (key, values) => translate(locale, key, values),
        st: locale === 'en' ? englishServerText : sameText,
    }), [locale, setLocale]);

    // 読み上げソフトと自動翻訳が正しい言語として扱えるよう、<html lang> とタイトルも合わせる。
    useEffect(() => {
        document.documentElement.lang = locale;
        document.title = translate(locale, 'app.title');
    }, [locale]);

    return <I18nContext.Provider value={value}>{children}</I18nContext.Provider>;
}

export function useI18n(): I18nValue {
    return useContext(I18nContext);
}

/** 上部バー右端とログイン画面右上に置く切り替え。狭い画面では JA / EN の短い表記にする。 */
export function LanguageSwitch({ className = '' }: { className?: string }) {
    const { locale, setLocale, t } = useI18n();

    return (
        <div className={`admin-language${className === '' ? '' : ` ${className}`}`} role="group" aria-label={t('language.label')}>
            {LOCALES.map((item) => (
                <button
                    type="button"
                    key={item.code}
                    lang={item.code}
                    className={`admin-language__option${locale === item.code ? ' is-active' : ''}`}
                    aria-pressed={locale === item.code}
                    aria-label={item.label}
                    onClick={() => setLocale(item.code)}
                >
                    <span className="admin-language__full" aria-hidden="true">{item.label}</span>
                    <span className="admin-language__short" aria-hidden="true">{item.short}</span>
                </button>
            ))}
        </div>
    );
}
