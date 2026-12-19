import { contentJa } from './areas/content';
import { managementJa } from './areas/management';
import { pricingJa } from './areas/pricing';
import { recordsJa } from './areas/records';

/**
 * 管理画面の文言（日本語）。ここが基準で、en.ts は同じキーをすべて持つ。
 * キーを足すときは必ず両方に足す。{name} の形は i18n.tsx の t() が値に置き換える。
 *
 * このファイルには全画面で共有するもの（メニュー・枠・ダッシュボード・ログイン）を置く。
 * 各画面の文言は areas/ にあり、日本語と英語を同じファイルに並べている:
 *   areas/pricing.ts     価格管理・価格取得診断
 *   areas/content.ts     お知らせ・よくある質問・営業カレンダー
 *   areas/records.ts     お問い合わせ・公開文書
 *   areas/management.ts  サイト設定・管理者管理・パスワード変更・操作履歴
 */
export const ja = {
    ...pricingJa,
    ...contentJa,
    ...recordsJa,
    ...managementJa,

    'app.title': 'KUKA 管理画面',
    'app.sessionChecking': '認証情報を確認しています…',
    'app.sessionFailed': '認証を確認できませんでした。ログイン画面へ移動します。',
    'app.confirmLeavePricing': '価格管理に未保存の変更または処理中の操作があります。この画面を離れますか。',
    'app.confirmLogoutPricing': '価格管理に未保存の変更または処理中の操作があります。ログアウトしますか。',

    'language.label': '表示言語',

    'shell.brandCompany': 'Kuka Precious Metals Japan株式会社',
    'shell.brandTitle': '管理画面',
    'shell.menuLabel': '管理メニュー',
    'shell.openMenu': 'メニューを開く',
    'shell.closeMenu': 'メニューを閉じる',
    'shell.currentScreen': '現在の画面',
    'shell.notice': '価格・お知らせ・営業日・会社情報は、ここで公開した内容がそのまま公開サイトに出ます。',
    'shell.pending': '準備中',
    'shell.pendingAria': '未実装',
    'shell.logout': 'ログアウト',

    'pageHeader.overview': '{title}の概要',

    'common.close': '閉じる',
    'common.cancel': 'キャンセル',
    'common.previous': '前へ',
    'common.next': '次へ',
    'common.pageStatus': '{total} 件中 {page} / {lastPage} ページ',

    'nav.group.operations': '運用',
    'nav.group.management': '管理',
    'nav.group.system': 'システム',
    'nav.group.account': 'アカウント',

    'nav.dashboard.label': 'ダッシュボード',
    'nav.dashboard.mark': '概',
    'nav.dashboard.description': 'ログイン中のアカウントと、管理機能の実装状況を確認できます。',
    'nav.prices.label': '価格管理',
    'nav.signage.label': '店頭液晶表示',
    'nav.signage.mark': '映',
    'nav.signage.description': '公開済み価格を店頭液晶へ表示します。',
    'nav.prices.mark': '価',
    'nav.prices.description': '金・銀・プラチナ・パラジウムの買取参考価格を、下書き保存してから公開します。',
    'nav.news.label': 'お知らせ',
    'nav.news.mark': '報',
    'nav.news.description': '公開サイトのお知らせを下書き・予約・公開の状態で管理します。',
    'nav.faqs.label': 'よくある質問',
    'nav.faqs.mark': 'FAQ',
    'nav.faqs.description': 'FAQ本文・掲載先・表示順を下書き保存し、公開版を管理します。',
    'nav.calendar.label': '営業カレンダー',
    'nav.calendar.mark': '暦',
    'nav.calendar.description': '営業日・休業日を登録し、公開サイトの営業案内に反映します。',
    'nav.inquiries.label': 'お問い合わせ',
    'nav.inquiries.mark': '問',
    'nav.inquiries.description': '受信した問い合わせの一覧・既読・対応状況を管理します。',
    'nav.documents.label': '公開文書',
    'nav.documents.mark': '書',
    'nav.documents.description': '古物商許可・プライバシーポリシーなど、公開ページに載せる文書を管理します。',
    'nav.settings.label': 'サイト設定',
    'nav.settings.mark': '設',
    'nav.settings.description': '会社情報・連絡先・LINE・多言語の公開設定をまとめて管理します。',
    'nav.users.label': '管理者管理',
    'nav.users.mark': '人',
    'nav.users.description': '管理者アカウントの追加・役割の割当・有効/無効を管理します。',
    'nav.audit.label': '操作履歴',
    'nav.audit.mark': '歴',
    'nav.audit.description': '価格の公開や設定変更など、管理操作の記録を追跡します。',
    'nav.diagnostics.label': '価格取得診断',
    'nav.diagnostics.mark': '診',
    'nav.diagnostics.description': '外部価格と更新Slotの状態を読み取り専用で確認します。',
    'nav.account.label': 'パスワード変更',
    'nav.account.mark': '鍵',
    'nav.account.description': 'ログイン中のアカウントのパスワードを変更します。',

    'role.system_admin': 'SMASK システム管理者',
    'role.super_admin': 'KUKA 業務管理者',
    'role.price_editor': '価格編集者',
    'role.price_publisher': '価格公開者',
    'role.content_editor': 'コンテンツ編集者',
    'role.inquiry_operator': '問い合わせ担当者',
    'role.auditor': '監査担当者',
    'role.unassigned': '未割当',
    'role.separatorShort': '・',
    'role.separatorLong': '、',

    'dashboard.summaryAria': 'アカウントの状況',
    'dashboard.role': '役割',
    'dashboard.roleNote': '割り当てられた権限の範囲で操作できます',
    'dashboard.permissions': '保有権限',
    'dashboard.permissionsUnit': ' 件',
    'dashboard.permissionsNote': 'メニューは権限に応じて出し分けられます',
    'dashboard.available': '操作できる機能',
    'dashboard.availableNote': '権限のある管理機能の数',
    'dashboard.ready': '実装済み',
    'dashboard.readyNote': 'APIとテーブルが揃っている機能',
    'dashboard.featuresTitle': '管理機能',
    'dashboard.featuresLead': '権限のある機能だけが表示されます。「準備中」はAPIとテーブルがこれからのものです。',
    'dashboard.loginInfoTitle': 'ログイン情報',
    'dashboard.loginInfoLeadBefore': 'この内容は ',
    'dashboard.loginInfoLeadAfter': ' が返しているものです。',
    'dashboard.name': '氏名',
    'dashboard.loginId': 'ログインID',
    'dashboard.permissionList': '権限',

    'auth.title': '管理画面ログイン',
    'auth.loginId': 'ログインID',
    'auth.password': 'パスワード',
    'auth.remember': 'ログイン状態を保持する',
    'auth.submit': 'ログイン',
    'auth.checking': '確認中…',
    'auth.failed': 'ログインできませんでした。',
};

export type MessageKey = keyof typeof ja;
