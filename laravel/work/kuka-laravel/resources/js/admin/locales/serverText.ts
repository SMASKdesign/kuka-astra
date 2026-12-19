/**
 * サーバーが日本語で返してくる「決まった言葉」の英語表示。2026-11-10
 *
 * カテゴリ名・役割名・金属名などは API が日本語の文字列で返す（DB や config に日本語で入っている）。
 * 英語表示のときだけ、ここにある言葉を画面側で置き換える（i18n.tsx の st()）。
 * 日本語表示では何もしない。ここに無い言葉（お客様の入力・お知らせ本文・担当者名など）はそのまま出る。
 *
 * サーバー側の言葉を変えたり増やしたりしたら、ここにも同じ日本語をキーとして足す。
 * 足し忘れても壊れず、その言葉だけ日本語のまま表示される。
 */
export const serverTextEn: Record<string, string> = {
    // 金属名（metals テーブル）
    '金': 'Gold',
    '銀': 'Silver',
    'プラチナ': 'Platinum',
    'パラジウム': 'Palladium',

    // 役割名（RolePermissionSeeder）
    'SMASK システム管理者': 'SMASK System Administrator',
    'KUKA 業務管理者': 'KUKA Operations Administrator',
    '価格編集者': 'Price Editor',
    '価格公開者': 'Price Publisher',
    'コンテンツ編集者': 'Content Editor',
    '問い合わせ担当者': 'Inquiry Operator',
    '監査担当者': 'Auditor',

    // お知らせのカテゴリ（NoticeController::CATEGORIES）
    '重要なお知らせ': 'Important notices',
    '営業日・休業日': 'Business days and closures',
    '価格関連のお知らせ': 'Price-related notices',
    '書類・手続き関連': 'Documents and procedures',
    'システム・サービス': 'System and services',
    'その他': 'Other',

    // よくある質問のカテゴリと掲載先（config/faqs.php）
    '買取品目': 'Purchase items',
    '査定・価格': 'Assessment and prices',
    '本人確認・必要書類': 'ID and required documents',
    'お支払い': 'Payment',
    'ご来店・相談': 'Visits and consultation',
    '法人・事業者': 'Corporate and business customers',

    // 公開文書のカテゴリ（config/documents.php）
    '各種ご案内': 'General information',
    '本人確認・取引時確認': 'Identity and transaction verification',
    '個人のお客様向け': 'For individual customers',
    '法人・事業者向け': 'For corporate and business customers',
    'お取引ガイド': 'Trading guide',

    // お問い合わせの区分とご用件（PublicInquiryController）
    '個人': 'Individual',
    '法人': 'Corporate',
    '買取品目について': 'About purchase items',
    'ご来店について': 'About visiting the store',
    '法人・大量取引について': 'About corporate and bulk transactions',
    '個人情報・開示等に関するお問い合わせ': 'Personal information and disclosure requests',

    // 営業カレンダーが定休日に自動で付ける注記（BusinessCalendar）
    '定休日': 'Regular closing day',

    // 操作履歴の担当者欄に出る、人ではない実行者（AuditLogController / PricingSlotScheduler）
    'システム': 'System',
    '価格取得ボット': 'Price fetch bot',

    // 管理者の氏名のうち、決まった呼び名で登録されているもの（管理者一覧・左下の表示・ダッシュボード）。
    // 人の名前はここに足さない。足した言葉は、英語表示のとき氏名欄でこの英語に置き換わる。
    '管理者': 'Administrator',
    '株式会社スマスク': 'SMASK Inc.',
};
