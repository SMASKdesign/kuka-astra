export type ViewId =
    | 'dashboard'
    | 'prices'
    | 'signage'
    | 'diagnostics'
    | 'news'
    | 'calendar'
    | 'inquiries'
    | 'documents'
    | 'faqs'
    | 'settings'
    | 'users'
    | 'audit'
    | 'account';

export type NavigationItem = {
    id: ViewId;
    label: string;
    mark: string;
    description: string;
    /** 表示に必要な権限。未指定なら全員に表示する。 */
    permission?: string;
    /** 画面を動かすために必要なもの。実装済みなら null。 */
    pending: { api: string[]; tables: string[] } | null;
};

/** key は表示言語の辞書（locales/*.ts の nav.group.<key>）を引くためのもの。先頭の無名グループには無い。 */
export type NavigationGroupKey = 'operations' | 'management' | 'system' | 'account';
export type NavigationGroup = { group: string; key?: NavigationGroupKey; items: NavigationItem[] };

export const NAVIGATION: NavigationGroup[] = [
    {
        group: '',
        items: [
            {
                id: 'dashboard',
                label: 'ダッシュボード',
                mark: '概',
                description: 'ログイン中のアカウントと、管理機能の実装状況を確認できます。',
                pending: null,
            },
        ],
    },
    {
        group: '運用',
        key: 'operations',
        items: [
            {
                id: 'prices',
                label: '価格管理',
                mark: '価',
                description: '金・銀・プラチナ・パラジウムの買取参考価格を、下書き保存してから公開します。',
                permission: 'prices.view',
                pending: null,
            },
            {
                id: 'signage',
                label: '店頭液晶表示',
                mark: '映',
                description: '公開済み価格を店頭液晶へ表示します。',
                permission: 'prices.view',
                pending: null,
            },
            {
                id: 'news',
                label: 'お知らせ',
                mark: '報',
                description: '公開サイトのお知らせを下書き・予約・公開の状態で管理します。',
                permission: 'news.manage',
                pending: null,
            },
            {
                id: 'faqs',
                label: 'よくある質問',
                mark: 'FAQ',
                description: 'FAQ本文・掲載先・表示順を下書き保存し、公開版を管理します。',
                permission: 'faq.manage',
                pending: null,
            },
            {
                id: 'calendar',
                label: '営業カレンダー',
                mark: '暦',
                description: '営業日・休業日を登録し、公開サイトの営業案内に反映します。',
                permission: 'calendar.manage',
                pending: null,
            },
            {
                id: 'inquiries',
                label: 'お問い合わせ',
                mark: '問',
                description: '受信した問い合わせの一覧・既読・対応状況を管理します。',
                permission: 'inquiries.view',
                pending: null,
            },
            {
                id: 'documents',
                label: '公開文書',
                mark: '書',
                description: '古物商許可・プライバシーポリシーなど、公開ページに載せる文書を管理します。',
                permission: 'documents.manage',
                pending: null,
            },
        ],
    },
    {
        group: '管理',
        key: 'management',
        items: [
            {
                id: 'settings',
                label: 'サイト設定',
                mark: '設',
                description: '会社情報・連絡先・LINE・多言語の公開設定をまとめて管理します。',
                permission: 'settings.manage',
                pending: null,
            },
            {
                id: 'users',
                label: '管理者管理',
                mark: '人',
                description: '管理者アカウントの追加・役割の割当・有効/無効を管理します。',
                permission: 'users.manage',
                pending: null,
            },
            {
                id: 'audit',
                label: '操作履歴',
                mark: '歴',
                description: '価格の公開や設定変更など、管理操作の記録を追跡します。',
                permission: 'audit.view',
                pending: null,
            },
        ],
    },
    {
        group: 'システム',
        key: 'system',
        items: [
            {
                id: 'diagnostics',
                label: '価格取得診断',
                mark: '診',
                description: '外部価格と更新Slotの状態を読み取り専用で確認します。',
                permission: 'pricing.diagnostics',
                pending: null,
            },
        ],
    },
    {
        group: 'アカウント',
        key: 'account',
        items: [
            {
                id: 'account',
                label: 'パスワード変更',
                mark: '鍵',
                description: 'ログイン中のアカウントのパスワードを変更します。',
                pending: null,
            },
        ],
    },
];

export const ALL_VIEWS: NavigationItem[] = NAVIGATION.flatMap((group) => group.items);

export function findView(id: string): NavigationItem | undefined {
    return ALL_VIEWS.find((item) => item.id === id);
}

export function isVisible(item: NavigationItem, permissions: string[]): boolean {
    return item.permission === undefined || permissions.includes(item.permission);
}

/** /admin/prices → 'prices'、/admin → 'dashboard' */
export function viewFromPath(pathname: string): ViewId {
    const segment = pathname.replace(/^\/admin\/?/, '').split('/')[0] ?? '';
    return findView(segment)?.id ?? 'dashboard';
}

export function pathForView(view: ViewId): string {
    return view === 'dashboard' ? '/admin' : `/admin/${view}`;
}
