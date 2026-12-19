/**
 * サーバーが返すメッセージ（保存結果・入力エラー・操作できない理由）の英語表示。2026-11-10
 *
 * サーバー側（app/Http/Controllers/Api/V1/Admin と app/Services）のメッセージは日本語で直接書かれている。
 * そこには手を入れず、英語表示のときだけ画面側でここにある文へ置き換える（i18n.tsx の serverMessage()）。
 * ここに無い文はそのまま（日本語のまま）表示される。
 * 日本語表示のときは、英文で返ってくる Laravel 標準の入力エラーだけを日本語に直す（このファイルの後半）。
 *
 * 置き換えの順番:
 *   1. EXACT    … 文がまるごと一致するもの
 *   2. PATTERNS … 数字や名前が入る文
 *   3. FIELDS   … Laravel 標準の入力エラー（"The 氏名 field is required." の形）に入っている項目名
 * サーバーのメッセージを変えたり増やしたりしたら、ここにも同じ日本語を足す。
 */

const EXACT: Record<string, string> = {
    // 共通・認証
    'このアカウントは停止されています。': 'This account has been suspended.',
    '別の画面で更新されています。再読み込みしてからやり直してください。': 'This was updated on another screen. Reload and try again.',
    '日付の形式が正しくありません。': 'The date format is not valid.',

    // 営業カレンダー
    '定休日を保存しました。': 'Regular closing days saved.',
    '通常の営業日に戻しました。': 'Restored to a normal business day.',

    // 公開文書
    '下書きの公開書類を作成しました。': 'Created a draft public document.',
    '書類情報を更新しました。': 'Document details updated.',
    '新しいPDF版を登録しました。': 'New PDF version registered.',
    '書類を公開しました。': 'Document published.',
    '書類を非公開にしました。': 'Document unpublished.',
    '書類をアーカイブしました。': 'Document archived.',
    '公開できるPDFが登録されていません。': 'No PDF that can be published has been registered.',
    'PDFを保存できませんでした。': 'Could not save the PDF.',

    // ファイル保管庫
    '情報を更新しました。': 'Details updated.',
    '公開書類の版履歴から参照されているため、このファイルは削除できません。': 'This file cannot be deleted because the version history of a public document refers to it.',
    '実ファイルを削除できなかったため、登録情報は維持しました。': 'The file itself could not be deleted, so its record was kept.',
    'ファイルを削除しました。': 'File deleted.',

    // よくある質問
    'FAQを下書きで作成しました。': 'FAQ created as a draft.',
    '新しい下書き版を保存しました。': 'New draft version saved.',
    'FAQを公開しました。': 'FAQ published.',
    'FAQをアーカイブしました。': 'FAQ archived.',
    'アーカイブ依頼を記録しました。': 'Archive request recorded.',
    '公開できる下書きがありません。': 'There is no draft that can be published.',

    // お問い合わせ
    '対応状況を更新しました。': 'Handling status updated.',
    'お問い合わせを削除しました。': 'Inquiry deleted.',

    // お知らせ
    'お知らせを作成しました。': 'Notice created.',
    'お知らせを更新しました。': 'Notice updated.',
    '公開しました。': 'Published.',
    '公開中のお知らせだけ公開を停止できます。': 'Only a published notice can be unpublished.',
    '公開を停止しました。': 'Unpublished.',
    '下書きとして復元しました。': 'Restored as a draft.',
    'お知らせを削除しました。': 'Notice deleted.',

    // パスワード
    '現在のパスワードが違います。': 'The current password is incorrect.',
    'パスワードを変更しました。': 'Password changed.',

    // サイト設定
    'LINEのURLはHTTPSで入力してください。': 'Enter the LINE URL starting with https.',
    '公式LINEを有効にするにはQR画像を登録してください。': 'Register a QR image to enable the official LINE account.',
    'QR画像を保存できませんでした。': 'Could not save the QR image.',
    'サイト設定を保存しました。': 'Site settings saved.',
    'テストメール送信先を入力するか、問い合わせ通知先を設定してください。': 'Enter a test email recipient, or set the inquiry notification address.',
    'SMTP設定が完了していません。保存内容を確認してください。': 'The SMTP settings are incomplete. Check what has been saved.',
    'SMTP設定が完了していません。': 'The SMTP settings are incomplete.',
    'テストメールを送信しました。': 'Test email sent.',
    'テストメールを送信できませんでした。SMTP設定を確認してください。': 'Could not send the test email. Check the SMTP settings.',

    // 管理者管理
    '管理者を追加しました。': 'Administrator added.',
    '管理者を更新しました。': 'Administrator updated.',
    '管理者を削除しました。': 'Administrator deleted.',
    'システム管理者はこの画面から変更できません。': 'The system administrator cannot be changed from this screen.',
    'KUKA 業務管理者の変更はSMASK システム管理者だけが実行できます。': 'Only the SMASK System Administrator can change a KUKA Operations Administrator.',
    'ログイン中の自分のKUKA 業務管理者権限は外せません。': 'You cannot remove the KUKA Operations Administrator role from your own account while logged in.',
    '最後のKUKA 業務管理者は権限変更・停止・削除できません。': 'The last KUKA Operations Administrator cannot have its role changed, be suspended or be deleted.',

    // 価格管理
    '公開する金属と並び順を下書きへ保存しました。': 'Saved the metals to publish and their order as a draft.',
    '金属の表示設定を公開しました。価格と表示日時は変更していません。': 'Published the metal display settings. Prices and display times were not changed.',
    '金属別公開は終了しました。4金属一括公開を使用してください。': 'Publishing metal by metal has been retired. Use the all-four-metals publish.',
    '価格の計算に使用できない数値です。': 'This number cannot be used to calculate a price.',
    '計算結果がマイナスになります。係数と調整額を確認してください。': 'The calculated result is negative. Check the coefficient and the adjustment.',
    '計算結果が大きすぎます。': 'The calculated result is too large.',
    'この金属は新しい価格管理へ移行済みです。基準価格・3区分の設定画面を使用してください。': 'This metal has moved to the new price management. Use the base price and three-category settings screen.',
    'この金属に属さない品位が含まれています。': 'A grade that does not belong to this metal is included.',
    '公開する品位を1つ以上選んでください。': 'Select at least one grade to publish.',
    'この金属の価格設定が初期化されていません。': 'The price settings for this metal have not been initialised.',
    '4金属の設定を保存してから有効にしてください。': 'Save the settings for all four metals before enabling this.',
    'KUKA基準価格の係数は0以上・小数6桁以内で入力してください。': 'Enter the KUKA base price coefficient as 0 or more, with up to 6 decimal places.',
    'KUKA基準価格の調整額は+/-を含む8桁以内の整数で入力してください。': 'Enter the KUKA base price adjustment as an integer of up to 8 digits (a + or - sign is allowed).',
    '品位の係数は0以上・小数6桁以内で入力してください。': 'Enter the grade coefficient as 0 or more, with up to 6 decimal places.',
    '品位の調整額は+/-を含む8桁以内の整数で入力してください。': 'Enter the grade adjustment as an integer of up to 8 digits (a + or - sign is allowed).',
    '手動基準価格を入力してください。': 'Enter the manual base price.',
    '別の金属の品位は使用できません。': 'A grade of another metal cannot be used.',
    '新しい品位には固有の識別子が必要です。': 'A new grade needs its own identifier.',
    '品位名を入力してください。': 'Enter the grade name.',
    '手動を選択した品位には価格を入力してください。': 'Enter a price for each grade set to manual.',
    '本日の外部価格をまだ取得していません。取得後に公開してください。': 'Today\'s external price has not been fetched yet. Publish after fetching it.',
    '公開処理の識別情報が不正です。': 'The publish operation identifier is not valid.',
    '価格設定がありません。': 'There are no price settings.',
    '公開処理の識別子が別の金属と重複しています。': 'The publish operation identifier is already used by another metal.',
    '公開用の設定がまだ確定されていません。': 'The settings for publishing have not been finalised yet.',
    '有効な価格区分には公開する品位を1つ以上設定してください。': 'Set at least one grade to publish in each active price category.',
    '価格取得元の設定版が一致しません。': 'The price source settings version does not match.',
    '本日正常取得した最新価格のみ公開できます。公表日時と取得日時を確認してください。': 'Only the latest price fetched successfully today can be published. Check the announcement time and the fetch time.',
    '金属が取得対象にありません。': 'This metal is not among the fetch targets.',
    '取得失敗': 'Fetch failed',
    '価格取得元の保存設定が不正です。': 'The saved price source settings are not valid.',
    '価格取得元の切替はSMASKシステム管理者のみ実行できます。': 'Only the SMASK System Administrator can switch the price source.',
    '価格取得元が不正です。': 'The price source is not valid.',
    '別の画面で価格取得元が変更されています。再読み込みしてください。': 'The price source was changed on another screen. Reload the page.',
    '外部価格を確認できません。': 'Could not confirm the external price.',
    '未対応の価格取得元です。': 'This price source is not supported.',
    '田中の金属価格・公表時刻を確認できません。': 'Could not confirm the Tanaka metal price and announcement time.',
    'パラジウム専用価格を他の金属へ流用できません。': 'A palladium-only price cannot be reused for another metal.',
    '公開条件が不正です。': 'The publish conditions are not valid.',
    '4金属が揃っていないため公開しません。': 'Not published because not all four metals are ready.',
    '再公開元が見つかりません。': 'The publication to republish was not found.',
    '再公開データに4金属が揃っていません。': 'The data to republish does not include all four metals.',

    // 外部価格の取得（原因の説明）
    'ネットジャパンの一般買取価格を取得できませんでした。': 'Could not fetch the Net Japan standard purchase price.',
    'ネットジャパンの一般買取価格データがJSONではありません。': 'The Net Japan standard purchase price data is not JSON.',
    'ネットジャパンの一般買取価格データが想定形式ではありません。': 'The Net Japan standard purchase price data is not in the expected format.',
    'ネットジャパンの一般買取価格・公表日時を特定できません。': 'Could not identify the Net Japan standard purchase price and announcement time.',
    'ネットジャパンの一般買取価格の公表日時が不正または古すぎます。': 'The announcement time of the Net Japan standard purchase price is invalid or too old.',
    'ネットジャパンの価格ページを取得できませんでした。': 'Could not fetch the Net Japan price page.',
    'ネットジャパンの業者向け価格を取得できませんでした。': 'Could not fetch the Net Japan trade price.',
    'ネットジャパンの業者向け買取APIを識別できません。価格を更新せず確認が必要です。': 'Could not identify the Net Japan trade purchase API. Prices were not updated; this needs checking.',
    'ネットジャパンの価格データが想定形式ではありません。': 'The Net Japan price data is not in the expected format.',
    'ネットジャパンのパラジウム価格・公表日時を特定できません。': 'Could not identify the Net Japan palladium price and announcement time.',
    'ネットジャパンのパラジウム価格・日時が不正です。': 'The Net Japan palladium price or time is not valid.',
    'アプレのページで相場の発表日時を特定できませんでした（構造変化の可能性）。': 'Could not identify the announcement time on the Apre page (the page structure may have changed).',
    'アプレのページでパラジウムの価格が見つかりませんでした（構造変化の可能性）。': 'Could not find the palladium price on the Apre page (the page structure may have changed).',
    '田中ページの価格日付を特定できませんでした（構造変化の可能性）。': 'Could not identify the price date on the Tanaka page (the page structure may have changed).',
    '田中ページの価格表（#metal_price）が見つかりませんでした（構造変化の可能性）。': 'Could not find the price table (#metal_price) on the Tanaka page (the page structure may have changed).',

    // 価格の参照元の呼び名（Metal モデル）
    '田中貴金属の店頭買取価格': 'Tanaka Kikinzoku over-the-counter purchase price',
    'アプレの買取価格': 'Apre purchase price',
    '手入力': 'manual entry',
};

/** 入力項目の呼び名。長いものから先に置き換える（「新しいパスワード」を「パスワード」より先に）。 */
const FIELDS: Record<string, string> = {
    '現在のパスワード': 'current password',
    '新しいパスワード': 'new password',
    'ログインID': 'login ID',
    '氏名': 'name',
    '役割': 'roles',
    'パスワード': 'password',
    '定休日': 'regular closing days',
    '注意書き': 'note',
    '区分': 'type',
    '理由': 'reason',
    '開店時刻': 'opening time',
    '閉店時刻': 'closing time',
    '改定日': 'revision date',
    '対応状況': 'handling status',
    '社内メモ': 'internal note',
    'ファイル': 'files',
    '表示名': 'display name',
    '代替テキスト': 'alt text',
    '金属': 'metals',
    'タイトル': 'title',
    'URLスラッグ': 'URL slug',
    'カテゴリ': 'category',
    '公開日時': 'publish date and time',
    'サイト名': 'site name',
    '会社名': 'company name',
    '代表取締役': 'representative director',
    '設立': 'date founded',
    '資本金': 'capital',
    '法人番号': 'corporate number',
    '事業内容': 'business description',
    '電話番号': 'phone number',
    'メールアドレス': 'email address',
    '所在地': 'address',
    '営業時間': 'business hours',
    '古物商許可番号': 'secondhand dealer licence number',
    '公安委員会': 'public safety commission',
    '許可番号': 'licence number',
    '適格請求書発行事業者登録番号': 'qualified invoice issuer registration number',
    'LINEのURL': 'LINE URL',
    '公式LINE': 'official LINE',
    'LINE QR画像': 'LINE QR image',
    '公開サイトのURL': 'public site URL',
    '問い合わせ受付': 'inquiry acceptance',
    'SMTPホスト': 'SMTP host',
    'SMTPポート': 'SMTP port',
    'SMTP接続方式': 'SMTP connection method',
    'SMTPユーザー名': 'SMTP username',
    'SMTPパスワード': 'SMTP password',
    '送信元メールアドレス': 'sender email address',
    '送信元名': 'sender name',
    '問い合わせ通知先メールアドレス': 'inquiry notification email address',
    '問い合わせ通知': 'inquiry notification',
    'ユーザー自動返信': 'customer auto-reply',
    '自動返信 Reply-To メールアドレス': 'auto-reply Reply-To email address',
    '自動返信Reply-Toメールアドレス': 'auto-reply Reply-To email address',
    '自動返信件名': 'auto-reply subject',
    '自動返信本文': 'auto-reply body',
    'テストメール送信先': 'test email recipient',
    '変更理由': 'reason for change',
    '参照元': 'source',
    '参考価格（手入力）': 'reference price (manual entry)',
    '品位の表示名': 'grade display name',
    '係数': 'coefficient',
    '調整額': 'adjustment',
};

const FIELD_NAMES = Object.keys(FIELDS).sort((a, b) => b.length - a.length);
const JAPANESE = /[぀-ヿ一-鿿]/;
const MORE_ERRORS = /\s*\(and \d+ more errors?\)$/;

const part = (text: string): string => EXACT[text] ?? FIELDS[text] ?? text;
const monthDay = (month: string, day: string): string => new Date(2000, Number(month) - 1, Number(day)).toLocaleDateString('en-US', { month: 'long', day: 'numeric' });
const capitalised = (text: string): string => text.charAt(0).toUpperCase() + text.slice(1);

const PATTERNS: [RegExp, (match: RegExpMatchArray) => string][] = [
    [/^(\d+)件のファイルを追加しました。$/, (m) => `Added ${m[1]} file(s).`],
    [/^(\d+)月(\d+)日の予定を保存しました。$/, (m) => `Saved the schedule for ${monthDay(m[1], m[2])}.`],
    [/^使用できないプレースホルダーがあります: (.*)$/, (m) => `These placeholders cannot be used: ${m[1]}`],
    // 金属コード入りの文は、下の「…が設定されていません。」より先に見る。
    [/^([A-Z_]+)の価格取得元が設定されていません。$/, (m) => `No price source is set for ${m[1]}.`],
    [/^(.+)が設定されていません。$/, (m) => `${capitalised(part(m[1]))} is not set.`],
    [/^(.+)をまだ取得できていません。参照元を手入力に変えるか、取得を実行してください。$/, (m) => `${capitalised(part(m[1]))} has not been fetched yet. Change the source to manual entry, or run a fetch.`],
    [/^([A-Z_]+)の保存済み設定がありません。$/, (m) => `There are no saved settings for ${m[1]}.`],
    [/^([A-Z_]+)の確認済み外部価格がありません。$/, (m) => `There is no confirmed external price for ${m[1]}.`],
    [/^([A-Z_]+)・(.+)の手動価格は担当者の公開操作が必要です。$/, (m) => `The manual price for ${m[1]} (${part(m[2])}) must be published by a staff member.`],
    [/^([A-Z_]+)・(.+)の有効区分に公開品位がありません。$/, (m) => `${m[1]} (${part(m[2])}): the active category has no grade to publish.`],
    [/^ネットジャパンの(.+?)一般買取価格を特定できません。$/, (m) => `Could not identify the Net Japan standard purchase price for ${m[1]}.`],
    [/^ネットジャパンの(.+?)一般買取価格が不正です。$/, (m) => `The Net Japan standard purchase price for ${m[1]} is not valid.`],
    [/^ネットジャパンの(.+?)一般買取価格を確認できません。$/, (m) => `Could not confirm the Net Japan standard purchase price for ${m[1]}.`],
    [/^アプレのページ取得に失敗しました[：（]\s*(.*?)）?。?$/, (m) => `Could not fetch the Apre page: ${m[1]}`],
    [/^田中ページの取得に失敗しました[：（]\s*(.*?)）?。?$/, (m) => `Could not fetch the Tanaka page: ${m[1]}`],
    [/^アプレのページで複数のパラジウム価格が一致しません（(.*?)）?。?$/, (m) => `The palladium prices on the Apre page do not agree (${m[1]}).`],
    [/^外部価格の取得: (.*)$/, (m) => `External price fetch: ${serverMessageEn(m[1])}`],
];

/** 日本語のメッセージを英語にする。対応する文が無ければ受け取った文字列をそのまま返す。 */
export function serverMessageEn(message: string): string {
    const more = MORE_ERRORS.exec(message)?.[0] ?? '';
    const text = (more === '' ? message : message.slice(0, -more.length)).trim();

    const exact = EXACT[text];
    if (exact !== undefined) return exact + more;

    for (const [pattern, build] of PATTERNS) {
        const match = pattern.exec(text);
        if (match !== null) return build(match) + more;
    }

    // Laravel 標準の入力エラー: 文は英語で、項目名だけが日本語。
    let replaced = text;
    for (const name of FIELD_NAMES) {
        if (replaced.includes(name)) replaced = replaced.split(name).join(FIELDS[name]);
    }

    return JAPANESE.test(replaced) ? message : replaced + more;
}

/* ------------------------------------------------------------------ 日本語表示のとき
 *
 * サーバーに日本語のメッセージ定義（lang/ja）が無いので、Laravel 標準の入力エラーは日本語表示でも
 * "The 氏名 field is required." のように英文＋日本語の項目名で返ってくる。
 * 日本語表示のときは、その決まった英文だけを日本語の文に直す（2026-11-10）。
 * もともと日本語で返ってくる文や、下の型に当てはまらない文には何もしない。
 */

/** 日本語の呼び名が付いていない項目（Laravel は項目のキーを空白区切りにして文に入れる）。 */
const FIELDS_JA: Record<string, string> = {
    'title': 'タイトル',
    'description': '説明',
    'version label': '版の名前',
    'category key': 'カテゴリ',
    'sort order': '表示順',
    'question': '質問',
    'answer': '回答',
    'excerpt': '概要',
    'body': '本文',
    'is important': '重要表示',
    'is indexable': '検索エンジンへの掲載',
    'is active': '有効・無効',
    'roles': '役割',
    'files': 'ファイル',
    'reason': '理由',
    'time': '時刻',
    'times': '更新時刻',
    'weekdays': '曜日',
    'month': '月',
    'metal': '金属',
    'category': '区分',
    'configuration': '価格設定',
    'version': '版番号',
    'q': '検索語',
    'baseline.coefficient': '基準価格の係数',
    'baseline.adjustment': '基準価格の調整額',
    'baseline.mode': '基準価格の決め方',
    'closed weekdays': '定休日',
    'profile visible': '会社概要に出す項目',
    'precious group source': '価格取得元',
    'password': 'パスワード',
};

/** "files.0" のような「何番目」の指定は外して呼び名を探す。無ければ受け取った名前のまま。 */
const fieldJa = (name: string): string => FIELDS_JA[name] ?? FIELDS_JA[name.replace(/\.\d+$/, '')] ?? name;

const GENERAL_JA: Record<string, string> = {
    'These credentials do not match our records.': 'ログインIDまたはパスワードが違います。',
    'The password is incorrect.': 'パスワードが違います。',
    'The provided password is incorrect.': 'パスワードが違います。',
    'Too Many Attempts.': '試行回数が多すぎます。しばらく待ってからやり直してください。',
    'Unauthenticated.': 'ログインの有効期限が切れました。ログインし直してください。',
    'This action is unauthorized.': 'この操作を行う権限がありません。',
    'Forbidden': 'この操作を行う権限がありません。',
    'CSRF token mismatch.': '画面の有効期限が切れました。再読み込みしてからやり直してください。',
    'Server Error': 'サーバーでエラーが発生しました。時間をおいてやり直してください。',
    'Not Found': '対象が見つかりません。',
    'The given data was invalid.': '入力内容に誤りがあります。',
};

/** Laravel 標準の入力エラー文（vendor の lang/en/validation.php）のうち、管理画面の API が使う規則ぶん。 */
const VALIDATION_JA: [RegExp, (match: RegExpMatchArray) => string][] = [
    [/^Too many login attempts\. Please try again in (\d+) seconds\.$/, (m) => `ログインの試行回数が多すぎます。${m[1]}秒後にやり直してください。`],
    [/^The (.+) field is required when .+\.$/, (m) => `${fieldJa(m[1])}は必須です。`],
    [/^The (.+) field is required\.$/, (m) => `${fieldJa(m[1])}は必須です。`],
    [/^The (.+) field must have a value\.$/, (m) => `${fieldJa(m[1])}は必須です。`],
    [/^The (.+) field must be present\.$/, (m) => `${fieldJa(m[1])}がありません。`],
    [/^The (.+) field is prohibited\.$/, (m) => `${fieldJa(m[1])}は指定できません。`],
    [/^The (.+) field must be accepted\.$/, (m) => `${fieldJa(m[1])}に同意してください。`],

    [/^The (.+) field must not have more than (\S+) items\.$/, (m) => `${fieldJa(m[1])}は${m[2]}件以内にしてください。`],
    [/^The (.+) field must not be greater than (\S+) kilobytes\.$/, (m) => `${fieldJa(m[1])}は${m[2]}KB以下にしてください。`],
    [/^The (.+) field must not be greater than (\S+) characters\.$/, (m) => `${fieldJa(m[1])}は${m[2]}文字以内で入力してください。`],
    [/^The (.+) field must not be greater than (\S+)\.$/, (m) => `${fieldJa(m[1])}は${m[2]}以下で入力してください。`],

    [/^The (.+) field must have at least (\S+) items\.$/, (m) => `${fieldJa(m[1])}は${m[2]}件以上にしてください。`],
    [/^The (.+) field must be at least (\S+) kilobytes\.$/, (m) => `${fieldJa(m[1])}は${m[2]}KB以上にしてください。`],
    [/^The (.+) field must be at least (\S+) characters\.$/, (m) => `${fieldJa(m[1])}は${m[2]}文字以上で入力してください。`],
    [/^The (.+) field must be at least (\S+)\.$/, (m) => `${fieldJa(m[1])}は${m[2]}以上で入力してください。`],

    [/^The (.+) field must have between (\S+) and (\S+) items\.$/, (m) => `${fieldJa(m[1])}は${m[2]}〜${m[3]}件にしてください。`],
    [/^The (.+) field must be between (\S+) and (\S+) kilobytes\.$/, (m) => `${fieldJa(m[1])}は${m[2]}〜${m[3]}KBにしてください。`],
    [/^The (.+) field must be between (\S+) and (\S+) characters\.$/, (m) => `${fieldJa(m[1])}は${m[2]}〜${m[3]}文字で入力してください。`],
    [/^The (.+) field must be between (\S+) and (\S+)\.$/, (m) => `${fieldJa(m[1])}は${m[2]}〜${m[3]}の範囲で入力してください。`],

    [/^The (.+) field must have more than (\S+) items\.$/, (m) => `${fieldJa(m[1])}は${m[2]}件より多くしてください。`],
    [/^The (.+) field must be greater than (\S+) kilobytes\.$/, (m) => `${fieldJa(m[1])}は${m[2]}KBより大きくしてください。`],
    [/^The (.+) field must be greater than (\S+) characters\.$/, (m) => `${fieldJa(m[1])}は${m[2]}文字より長くしてください。`],
    [/^The (.+) field must be greater than (\S+)\.$/, (m) => `${fieldJa(m[1])}は${m[2]}より大きい値で入力してください。`],

    [/^The (.+) field must contain (\S+) items\.$/, (m) => `${fieldJa(m[1])}は${m[2]}件にしてください。`],
    [/^The (.+) field must be (\S+) kilobytes\.$/, (m) => `${fieldJa(m[1])}は${m[2]}KBにしてください。`],
    [/^The (.+) field must be (\S+) characters\.$/, (m) => `${fieldJa(m[1])}は${m[2]}文字で入力してください。`],
    [/^The (.+) field must be (\S+) digits\.$/, (m) => `${fieldJa(m[1])}は${m[2]}桁の数字で入力してください。`],
    [/^The (.+) field must be (-?\d+(?:\.\d+)?)\.$/, (m) => `${fieldJa(m[1])}は${m[2]}にしてください。`],
    [/^The given (.+) has appeared in a data leak\. Please choose a different .+\.$/, (m) => `この${fieldJa(m[1])}は流出したパスワードの一覧に含まれています。別のものにしてください。`],

    [/^The (.+) field must be a string\.$/, (m) => `${fieldJa(m[1])}は文字で入力してください。`],
    [/^The (.+) field must be an integer\.$/, (m) => `${fieldJa(m[1])}は整数で入力してください。`],
    [/^The (.+) field must be a number\.$/, (m) => `${fieldJa(m[1])}は数値で入力してください。`],
    [/^The (.+) field must be true or false\.$/, (m) => `${fieldJa(m[1])}の値が正しくありません。`],
    [/^The (.+) field must be an array\.$/, (m) => `${fieldJa(m[1])}の形式が正しくありません。`],
    [/^The (.+) field must be a valid UUID\.$/, (m) => `${fieldJa(m[1])}の形式が正しくありません。`],
    [/^The (.+) field must be a valid JSON string\.$/, (m) => `${fieldJa(m[1])}の形式が正しくありません。`],
    [/^The (.+) field format is invalid\.$/, (m) => `${fieldJa(m[1])}の形式が正しくありません。`],
    [/^The (.+) field must be a valid date\.$/, (m) => `${fieldJa(m[1])}は正しい日付で入力してください。`],
    [/^The (.+) field must match the format (.+)\.$/, (m) => `${fieldJa(m[1])}は ${m[2]} の形式で入力してください。`],
    [/^The (.+) field must be a date after or equal to (.+)\.$/, (m) => `${fieldJa(m[1])}は${fieldJa(m[2])}以降の日付にしてください。`],
    [/^The (.+) field must be a date after (.+)\.$/, (m) => `${fieldJa(m[1])}は${fieldJa(m[2])}より後の日付にしてください。`],
    [/^The (.+) field must be a date before or equal to (.+)\.$/, (m) => `${fieldJa(m[1])}は${fieldJa(m[2])}以前の日付にしてください。`],
    [/^The (.+) field must be a date before (.+)\.$/, (m) => `${fieldJa(m[1])}は${fieldJa(m[2])}より前の日付にしてください。`],
    [/^The (.+) field must be a valid email address\.$/, (m) => `${fieldJa(m[1])}は正しいメールアドレスで入力してください。`],
    [/^The (.+) field must be a valid URL\.$/, (m) => `${fieldJa(m[1])}は正しいURLで入力してください。`],
    [/^The (.+) field confirmation does not match\.$/, (m) => `${fieldJa(m[1])}が確認用の入力と一致しません。`],
    [/^The (.+) field must match (.+)\.$/, (m) => `${fieldJa(m[1])}が${fieldJa(m[2])}と一致しません。`],
    [/^The (.+) field has a duplicate value\.$/, (m) => `${fieldJa(m[1])}に重複した値があります。`],
    [/^The (.+) field must be a file of type: (.+)\.$/, (m) => `${fieldJa(m[1])}は次の形式のファイルにしてください: ${m[2]}`],
    [/^The (.+) field must be a file\.$/, (m) => `${fieldJa(m[1])}はファイルを指定してください。`],
    [/^The (.+) field must be an image\.$/, (m) => `${fieldJa(m[1])}は画像ファイルにしてください。`],
    [/^The (.+) failed to upload\.$/, (m) => `${fieldJa(m[1])}のアップロードに失敗しました。`],
    [/^The (.+) field must contain at least one uppercase and one lowercase letter\.$/, (m) => `${fieldJa(m[1])}には大文字と小文字の両方を含めてください。`],
    [/^The (.+) field must contain at least one letter\.$/, (m) => `${fieldJa(m[1])}には英字を1文字以上含めてください。`],
    [/^The (.+) field must contain at least one number\.$/, (m) => `${fieldJa(m[1])}には数字を1文字以上含めてください。`],
    [/^The (.+) field must contain at least one symbol\.$/, (m) => `${fieldJa(m[1])}には記号を1文字以上含めてください。`],
    [/^The selected (.+) is invalid\.$/, (m) => `選択された${fieldJa(m[1])}は正しくありません。`],
    [/^The (.+) has already been taken\.$/, (m) => `この${fieldJa(m[1])}はすでに使われています。`],
];

const MORE_ERRORS_COUNT = /\s*\(and (\d+) more errors?\)$/;

/** 英文で返ってきた決まり文句を日本語にする。当てはまらない文は受け取った文字列をそのまま返す。 */
export function serverMessageJa(message: string): string {
    const moreMatch = MORE_ERRORS_COUNT.exec(message);
    const text = (moreMatch === null ? message : message.slice(0, -moreMatch[0].length)).trim();
    const more = moreMatch === null ? '' : `（ほか${moreMatch[1]}件）`;

    const general = GENERAL_JA[text];
    if (general !== undefined) return general + more;

    for (const [pattern, build] of VALIDATION_JA) {
        const match = pattern.exec(text);
        if (match !== null) return build(match) + more;
    }

    // もともと日本語の文に「(and 3 more errors)」だけ付いている場合は、その部分だけ直す。
    return moreMatch !== null && JAPANESE.test(text) ? text + more : message;
}
