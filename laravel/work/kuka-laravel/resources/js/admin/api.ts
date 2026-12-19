import axios from '../shared/http';
import { serverMessage } from './i18n';

export type AdminSession = {
    id: number;
    username: string;
    name: string;
    roles: string[];
    permissions: string[];
};

type DataResponse<T> = {
    data: T;
};

export async function initializeCsrf(): Promise<void> {
    await axios.get('/sanctum/csrf-cookie');
}

export async function login(username: string, password: string, remember: boolean): Promise<void> {
    await initializeCsrf();
    await axios.post('/admin/login', { username, password, remember });
}

export async function logout(): Promise<void> {
    await axios.post('/admin/logout');
}

export async function fetchSession(): Promise<AdminSession> {
    const response = await axios.get<DataResponse<AdminSession>>('/api/v1/admin/session');

    return response.data.data;
}



export async function updatePassword(
    currentPassword: string,
    password: string,
    passwordConfirmation: string,
): Promise<void> {
    await axios.put('/api/v1/admin/password', {
        current_password: currentPassword,
        password,
        password_confirmation: passwordConfirmation,
    });
}

export function errorMessage(error: unknown, fallback: string): string {
    if (!axios.isAxiosError(error)) {
        return fallback;
    }

    const data = error.response?.data as
        | { message?: string; errors?: Record<string, string[]> }
        | undefined;
    const validationMessage = data?.errors ? Object.values(data.errors)[0]?.[0] : undefined;
    const message = validationMessage ?? data?.message;

    // サーバーの文は日本語で返る。英語表示のときだけ画面側で英語に置き換える（日本語表示では何も変えない）。
    return message === undefined || message === null ? fallback : serverMessage(message);
}

export type PurityRow = {
    id: number;
    code: string;
    display_name: string;
    note: string;
    is_published: boolean;
    is_representative: boolean;
    sort_order: number;
    coefficient: string;
    adjustment: string;
    calculated_price: number | null;
    published_price: number | null;
};

export type MetalPrices = {
    id: number;
    code: string;
    slug: string;
    name: string;
    english_name: string;
    symbol: string;
    unit: string;
    accent: string;
    version: number;
    is_public: boolean;
    sort_order: number;
    published_is_public: boolean;
    published_sort_order: number;
    price_source: 'manual' | 'tanaka' | 'apre';
    external_source: 'tanaka' | 'apre' | null;
    external_label: string | null;
    manual_price: string | null;
    external_price: string | null;
    external_fetched_at: string | null;
    last_fetch: {
        status: 'success' | 'failed' | 'skipped';
        source_date: string | null;
        purchase_price: string | null;
        purchase_diff: string | null;
        message: string | null;
        at: string | null;
    } | null;
    published_at: string | null;
    published_reason: string | null;
    has_unpublished_changes: boolean;
    purities: PurityRow[];
};

export type SavePricesPayload = {
    version: number;
    reason: string;
    price_source: 'manual' | 'tanaka' | 'apre';
    reference_price: string;
    items: Array<{
        id: number;
        display_name: string;
        note: string;
        coefficient: string;
        adjustment: string;
        is_published: boolean;
        is_representative: boolean;
    }>;
};

export async function fetchMetals(): Promise<MetalPrices[]> {
    const response = await axios.get<DataResponse<MetalPrices[]>>('/api/v1/admin/metals');

    return response.data.data;
}

export async function saveDraft(code: string, payload: SavePricesPayload): Promise<MetalPrices> {
    const response = await axios.put<DataResponse<MetalPrices>>(`/api/v1/admin/metals/${code}/draft`, payload);

    return response.data.data;
}

export type MetalVisibility = {
    code: string;
    name: string;
    is_public: boolean;
    sort_order: number;
    published_is_public: boolean;
    published_sort_order: number;
};

/** 公開サイトに出す金属と並び順を保存済み下書きへ保存する。Publicはまだ変わらない。 */
export async function saveMetalVisibility(metals: { code: string; is_public: boolean }[]): Promise<MetalVisibility[]> {
    const response = await axios.put<DataResponse<MetalVisibility[]>>('/api/v1/admin/metals/visibility', { metals });
    return response.data.data;
}

export async function publishMetalVisibility(): Promise<MetalVisibility[]> {
    const response = await axios.post<DataResponse<MetalVisibility[]>>('/api/v1/admin/metals/visibility/publish');
    return response.data.data;
}

export async function publishPrices(code: string, payload: SavePricesPayload): Promise<MetalPrices> {
    const response = await axios.post<DataResponse<MetalPrices>>(`/api/v1/admin/metals/${code}/publish`, payload);

    return response.data.data;
}

/* ------------------------------------------------------------------ 共通 */

export type Paginated<T> = { data: T[]; meta: Record<string, unknown> & { current_page: number; last_page: number; total: number } };

type Query = Record<string, string | number | undefined>;

async function list<T>(url: string, params?: Query): Promise<Paginated<T>> {
    const response = await axios.get<Paginated<T>>(url, { params });

    return response.data;
}

/* ------------------------------------------------------------------ お知らせ */

export type Notice = {
    id: number;
    slug: string;
    title: string;
    category_code: string;
    category_label: string;
    excerpt: string;
    body: string[];
    is_important: boolean;
    is_indexable: boolean;
    status: 'draft' | 'scheduled' | 'published';
    is_visible: boolean;
    publish_at: string | null;
    author: string | null;
    updated_at: string | null;
    deleted_at: string | null;
};

export type NoticeInput = {
    title: string;
    slug: string;
    category_code: string;
    excerpt: string;
    body: string;
    is_important: boolean;
    is_indexable: boolean;
    status: Notice['status'];
    publish_at: string | null;
};

export const fetchNotices = (params?: Query) => list<Notice>('/api/v1/admin/notices', params);
export const createNotice = async (input: NoticeInput) => (await axios.post<DataResponse<Notice>>('/api/v1/admin/notices', input)).data.data;
export const updateNotice = async (id: number, input: NoticeInput) => (await axios.put<DataResponse<Notice>>(`/api/v1/admin/notices/${id}`, input)).data.data;
export const publishNotice = async (id: number) => (await axios.post<DataResponse<Notice>>(`/api/v1/admin/notices/${id}/publish`)).data.data;
export const unpublishNotice = async (id: number) => (await axios.post<DataResponse<Notice>>(`/api/v1/admin/notices/${id}/unpublish`)).data.data;
export const restoreNotice = async (id: number) => (await axios.post<DataResponse<Notice>>(`/api/v1/admin/notices/${id}/restore`)).data.data;
export const deleteNotice = (id: number) => axios.delete(`/api/v1/admin/notices/${id}`);

/* ------------------------------------------------------------------ お問い合わせ */

export type Inquiry = {
    id: number;
    customer_type: string;
    locale: string;
    category: string | null;
    name: string;
    company: string | null;
    email: string;
    phone: string | null;
    message: string;
    attachments: string[];
    status: 'unread' | 'read' | 'handled';
    admin_note: string;
    handler: string | null;
    handled_at: string | null;
    created_at: string | null;
};

export const fetchInquiries = (params?: Query) => list<Inquiry>('/api/v1/admin/inquiries', params);
export const updateInquiry = async (id: number, input: { status: Inquiry['status']; admin_note: string }) =>
    (await axios.put<DataResponse<Inquiry>>(`/api/v1/admin/inquiries/${id}`, input)).data.data;
export const deleteInquiry = (id: number) => axios.delete(`/api/v1/admin/inquiries/${id}`);

/* ------------------------------------------------------------------ メディア */

export type MediaAsset = {
    id: number;
    url: string;
    original_name: string;
    title: string;
    alt: string;
    mime_type: string;
    is_image: boolean;
    size: number;
    width: number | null;
    height: number | null;
    uploader: string | null;
    created_at: string | null;
};

export const fetchMedia = (params?: Query) => list<MediaAsset>('/api/v1/admin/media', params);
export async function uploadMedia(files: FileList): Promise<MediaAsset[]> {
    const form = new FormData();
    Array.from(files).forEach((file) => form.append('files[]', file));
    const response = await axios.post<DataResponse<MediaAsset[]>>('/api/v1/admin/media', form);

    return response.data.data;
}
export const updateMedia = async (id: number, input: { title: string; alt: string }) =>
    (await axios.put<DataResponse<MediaAsset>>(`/api/v1/admin/media/${id}`, input)).data.data;
export const deleteMedia = (id: number) => axios.delete(`/api/v1/admin/media/${id}`);

export type DocumentVersion = {
    id: number;
    version_label: string | null;
    revision_date: string | null;
    filename: string | null;
    size: number;
    registered_at: string | null;
    registered_by: string | null;
    is_current: boolean;
    preview_url: string;
};

export type PublicDocument = {
    id: number;
    title: string;
    description: string | null;
    category_key: string;
    category_label: string;
    status: 'draft' | 'published' | 'archived';
    sort_order: number;
    published_at: string | null;
    archived_at: string | null;
    current_version_id: number | null;
    current_version: DocumentVersion | null;
    versions: DocumentVersion[];
};

export type DocumentInput = {
    title: string;
    description: string;
    category_key: string;
    sort_order: number;
    version_label: string;
    revision_date: string;
};

export async function fetchDocuments(): Promise<{ data: PublicDocument[]; categories: Record<string, string>; maxKilobytes: number }> {
    const response = await axios.get<{ data: PublicDocument[]; meta: { categories: Record<string, string>; max_kilobytes: number } }>('/api/v1/admin/documents');
    return { data: response.data.data, categories: response.data.meta.categories, maxKilobytes: response.data.meta.max_kilobytes };
}

function documentForm(input: DocumentInput, pdf?: File): FormData {
    const form = new FormData();
    form.append('title', input.title);
    form.append('description', input.description);
    form.append('category_key', input.category_key);
    form.append('sort_order', String(input.sort_order));
    form.append('version_label', input.version_label);
    form.append('revision_date', input.revision_date);
    if (pdf) form.append('pdf', pdf);
    return form;
}

export async function createDocument(input: DocumentInput, pdf: File): Promise<PublicDocument> {
    const response = await axios.post<DataResponse<PublicDocument>>('/api/v1/admin/documents', documentForm(input, pdf));
    return response.data.data;
}

export async function updateDocument(id: number, input: DocumentInput): Promise<PublicDocument> {
    const response = await axios.put<DataResponse<PublicDocument>>(`/api/v1/admin/documents/${id}`, input);
    return response.data.data;
}

export async function replaceDocumentPdf(id: number, input: Pick<DocumentInput, 'version_label' | 'revision_date'>, pdf: File): Promise<PublicDocument> {
    const form = new FormData();
    form.append('version_label', input.version_label);
    form.append('revision_date', input.revision_date);
    form.append('pdf', pdf);
    const response = await axios.post<DataResponse<PublicDocument>>(`/api/v1/admin/documents/${id}/versions`, form);
    return response.data.data;
}

export async function transitionDocument(id: number, action: 'publish' | 'unpublish' | 'archive'): Promise<PublicDocument> {
    const response = await axios.post<DataResponse<PublicDocument>>(`/api/v1/admin/documents/${id}/${action}`);
    return response.data.data;
}

/* ------------------------------------------------------------------ よくある質問 */

export type FaqVersion = { id: number; question: string; answer: string; version_number: number; created_at: string | null; created_by: string | null };
export type FaqAssignment = {
    enabled: boolean; sort_order: number; featured: boolean;
    draft_enabled: boolean; draft_sort_order: number; draft_featured: boolean;
};
export type Faq = {
    id: number; category_key: string; category_label: string; status: 'draft' | 'published' | 'archived'; sort_order: number;
    current_version_id: number | null; draft_version_id: number | null; current_version: FaqVersion | null; draft_version: FaqVersion | null;
    versions: FaqVersion[]; items_assignment: FaqAssignment | null; updated_at: string | null;
};
export type FaqInput = {
    question: string; answer: string; category_key: string; sort_order: number;
    items_assignment: { enabled: boolean; sort_order: number; featured: boolean };
};
export async function fetchFaqs(): Promise<{ data: Faq[]; categories: Record<string, string> }> {
    const response = await axios.get<{ data: Faq[]; meta: { categories: Record<string, string> } }>('/api/v1/admin/faqs');
    return { data: response.data.data, categories: response.data.meta.categories };
}
export const createFaq = async (input: FaqInput) => (await axios.post<DataResponse<Faq>>('/api/v1/admin/faqs', input)).data.data;
export const updateFaq = async (id: number, input: FaqInput) => (await axios.put<DataResponse<Faq>>(`/api/v1/admin/faqs/${id}`, input)).data.data;
export const transitionFaq = async (id: number, action: 'publish' | 'archive') => (await axios.post<DataResponse<Faq>>(`/api/v1/admin/faqs/${id}/${action}`)).data.data;
export const requestFaqArchive = (id: number) => axios.post(`/api/v1/admin/faqs/${id}/archive-request`);

/* ------------------------------------------------------------------ サイト設定 */

export type SiteSettings = {
    site_name: string;
    company_name: string;
    representative: string;
    founded_on: string;
    capital_yen: number | null;
    corporate_number: string;
    business_description: string;
    /** 会社概要の表に出す項目（site_settings の列名） */
    profile_visible: string[];
    /** 会社概要に出せる項目の一覧と並び順（読み取り専用） */
    profile_fields: string[];
    phone: string;
    email: string;
    address: string;
    business_hours: string;
    holiday: string;
    antique_license: string;
    antique_license_authority: string;
    antique_license_number: string;
    invoice_registration_number: string;
    line_enabled: boolean;
    line_url: string;
    line_qr_url: string | null;
    public_url: string;
    contact_sending_enabled: boolean;
    smtp_host: string;
    smtp_port: number | null;
    smtp_scheme: 'smtp' | 'smtps';
    smtp_username: string;
    smtp_password_configured: boolean;
    mail_from_address: string;
    mail_from_name: string;
    smtp_configured: boolean;
    contact_sending_ready: boolean;
    inquiry_notification_enabled: boolean;
    inquiry_notification_email: string | null;
    inquiry_auto_reply_enabled: boolean;
    inquiry_auto_reply_reply_to: string | null;
    inquiry_auto_reply_subject: string;
    inquiry_auto_reply_body: string;
    updated_at: string | null;
};

export const fetchSettings = async () => (await axios.get<DataResponse<SiteSettings>>('/api/v1/admin/settings')).data.data;
export type SiteSettingsInput = Omit<SiteSettings, 'updated_at' | 'smtp_password_configured' | 'smtp_configured' | 'contact_sending_ready' | 'line_qr_url'> & {
    smtp_password: string;
};
export async function saveSettings(input: SiteSettingsInput, lineQr?: File | null): Promise<SiteSettings> {
    if (!lineQr) {
        return (await axios.put<DataResponse<SiteSettings>>('/api/v1/admin/settings', input)).data.data;
    }

    const form = new FormData();
    Object.entries(input).forEach(([key, value]) => {
        if (key === 'profile_visible' && Array.isArray(value)) {
            value.forEach((item) => form.append('profile_visible[]', String(item)));
        } else if (typeof value === 'boolean') {
            form.append(key, value ? '1' : '0');
        } else {
            form.append(key, value === null ? '' : String(value));
        }
    });
    form.append('line_qr', lineQr);
    return (await axios.post<DataResponse<SiteSettings>>('/api/v1/admin/settings', form)).data.data;
}
export const sendSettingsTestMail = async (recipient: string) =>
    (await axios.post<{ message: string; result: 'SUCCESS' | 'FAILED' }>('/api/v1/admin/settings/test-mail', { recipient: recipient || null })).data;

/* ------------------------------------------------------------------ 管理者 */

export type AdminUser = {
    id: number;
    username: string;
    name: string;
    roles: string[];
    role_names: string[];
    is_active: boolean;
    last_login_at: string | null;
    is_system_managed: boolean;
};

export type AdminUserInput = {
    username: string;
    name: string;
    roles: string[];
    is_active: boolean;
    password: string;
    password_confirmation: string;
};

export const fetchUsers = (params?: Query) => list<AdminUser>('/api/v1/admin/users', params);
export const createUser = async (input: AdminUserInput) => (await axios.post<DataResponse<AdminUser>>('/api/v1/admin/users', input)).data.data;
export const updateUser = async (id: number, input: AdminUserInput) => (await axios.put<DataResponse<AdminUser>>(`/api/v1/admin/users/${id}`, input)).data.data;
export const deleteUser = (id: number) => axios.delete(`/api/v1/admin/users/${id}`);

/* ------------------------------------------------------------------ 操作履歴 */

export type AuditEntry = {
    id: number;
    action: string;
    actor: string;
    subject_type: string | null;
    subject_id: string | null;
    before: Record<string, unknown> | null;
    after: Record<string, unknown> | null;
    metadata: Record<string, unknown> | null;
    ip_address: string | null;
    created_at: string | null;
};

export const fetchAuditLogs = (params?: Query) => list<AuditEntry>('/api/v1/admin/audit-logs', params);

/* ------------------------------------------------------------------ 営業カレンダー */

export type CalendarDay = {
    date: string;
    day: number;
    weekday: number;
    weekday_label: string;
    type: 'closed' | 'open' | 'special' | null;
    is_closed: boolean;
    is_weekly_closed: boolean;
    is_exception: boolean;
    note: string;
    open_time: string | null;
    close_time: string | null;
};

export type CalendarMonth = {
    month: string;
    label: string;
    closed_weekdays: number[];
    days: CalendarDay[];
};

export type CalendarResponse = {
    data: CalendarMonth;
    meta: { weekdays: string[]; calendar_notice: string; business_hours: string; today: string };
};

export type DayInput = {
    type: 'default' | 'closed' | 'open' | 'special';
    note: string;
    open_time: string | null;
    close_time: string | null;
};

export async function fetchCalendar(month?: string): Promise<CalendarResponse> {
    const response = await axios.get<CalendarResponse>('/api/v1/admin/business-days', { params: { month } });

    return response.data;
}

export async function saveWeeklyClosures(closedWeekdays: number[], calendarNotice: string): Promise<number[]> {
    const response = await axios.put<DataResponse<{ closed_weekdays: number[] }>>('/api/v1/admin/business-days/weekly', {
        closed_weekdays: closedWeekdays,
        calendar_notice: calendarNotice,
    });

    return response.data.data.closed_weekdays;
}

export async function saveBusinessDay(date: string, input: DayInput): Promise<CalendarMonth> {
    const response = await axios.put<DataResponse<CalendarMonth>>(`/api/v1/admin/business-days/${date}`, input);

    return response.data.data;
}
