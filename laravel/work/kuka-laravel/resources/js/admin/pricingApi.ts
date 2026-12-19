import axios from '../shared/http';
import type { MessageKey } from './i18n';

export const pricingCategories = ['business', 'general', 'sales'] as const;
export type PricingCategory = typeof pricingCategories[number];
/** 価格区分コード → 辞書のキー。表示名そのものは locales/areas/pricing.ts の pricing.category.* にある。 */
export const pricingCategoryKeys: Record<PricingCategory, MessageKey> = {
    business: 'pricing.category.business', general: 'pricing.category.general', sales: 'pricing.category.sales',
};

export type PricingRow = {
    key: string;
    display_name: string;
    note: string;
    coefficient: string;
    adjustment: string;
    x_source: 'external' | 'kuka';
    is_published: boolean;
    sort_order: number;
    value_mode: 'calculated' | 'manual';
    manual_price: number | null;
};
export type PricingConfiguration = {
    schema_version: 2;
    categories: Record<PricingCategory, {
        enabled: boolean;
        is_public: boolean;
        baseline: { x_source?: 'external' | 'business_auto'; coefficient: string; adjustment: string; mode: 'auto' | 'manual'; manual_price: number | null };
        items: PricingRow[];
    }>;
};
export type PublishedPricingRow = PricingRow & { price: string | number; reference_price: string };
export type PricingRun = {
    id: number;
    metal_code?: string;
    metal?: { code: string; name: string };
    baseline: string | number;
    external_price: string;
    source: string;
    source_published_at: string | null;
    fetched_at: string;
    published_at: string;
    display_at?: string | null;
    mode: string;
    morning_date: string | null;
    published_by: number | { name: string } | null;
    configuration: PricingConfiguration;
    prices: Partial<Record<PricingCategory, PublishedPricingRow[]>>;
};
export type PricingMetal = {
    code: string;
    name: string;
    version: number;
    draft: PricingConfiguration;
    approved: PricingConfiguration | null;
    external_price: string | null;
    source: string;
    external_published_at?: string | null;
    external_fetched_at?: string | null;
    external_fetch_status: 'success' | 'failed' | 'not_recorded';
    latest_run: PricingRun | null;
    auto_baseline: string | number | null;
    auto_baselines: Partial<Record<PricingCategory, string | number>> | null;
    current_public: { base: string; tiers: Partial<Record<PricingCategory, PricingSnapshotTier>> | null; display_at: string; mode: string } | null;
};
export type PricingDiagnostic = {
    metal: string; source: string; price: string | null;
    source_published_at: string | null; fetched_at: string | null;
    fetch_status: string; fetch_logged_at: string | null;
    slot_key: string | null; slot_status: string | null;
    slot_attempts: number | null; slot_last_attempt_at: string | null;
    read_count: number; two_read_match: boolean; has_error: boolean;
};
export type PricingSchedule = { weekdays: number[]; times: string[]; enabled: boolean; version: number; next_run_at: string | null };
export type PricingSourceSetting = { precious_group_source: 'tanaka' | 'netjapan' | 'apre'; version: number };
export type PricingWorkspace = { metals: PricingMetal[]; schedule: PricingSchedule; source_setting: PricingSourceSetting | null };
export type PricingSnapshotTier = {
    auto_base: string; manual_base: number | null; selected_base: string; public_base: string;
    is_public: boolean;
    prices: (PublishedPricingRow & { calculated_price: string; manual_price: number | null; selected_value: string })[];
};
export type PricingSnapshot = {
    id: number; mode: string; display_at: string; published_at: string; reason: string;
    republished_from: number | null;
    metals: Record<string, {
        auto_base: string; manual_base: number | null; selected_base: string; public_base: string;
        prices: Partial<Record<PricingCategory, (PublishedPricingRow & { calculated_price: string; manual_price: number | null; selected_value: string })[]>>;
        tiers?: Partial<Record<PricingCategory, PricingSnapshotTier>>;
    }>;
};
export type PricingHistory = { data: PricingSnapshot[]; current_page: number; last_page: number; total: number };
export type PricingHistoryFilter = { metal: string; category: string; from: string; to: string; page: number };

export async function fetchPricing(): Promise<PricingWorkspace> {
    return (await axios.get<PricingWorkspace>('/api/v1/admin/pricing', { timeout: 20000 })).data;
}

export async function fetchPricingDiagnostics(): Promise<PricingDiagnostic[]> {
    return (await axios.get<{ data: PricingDiagnostic[] }>('/api/v1/admin/pricing/diagnostics')).data.data;
}

export async function savePricing(code: string, publish: boolean, payload: {
    version: number; reason: string; configuration: PricingConfiguration;
}): Promise<PricingMetal> {
    const url = `/api/v1/admin/pricing/${encodeURIComponent(code)}/${publish ? 'publish' : 'draft'}`;
    const response = publish
        ? await axios.post<PricingMetal>(url, payload)
        : await axios.put<PricingMetal>(url, payload);
    return response.data;
}

export async function savePricingSchedule(schedule: PricingSchedule): Promise<void> {
    await axios.put('/api/v1/admin/pricing/schedule', schedule);
}

export async function savePricingSourceSetting(setting: PricingSourceSetting): Promise<PricingSourceSetting> {
    return (await axios.put<PricingSourceSetting>('/api/v1/admin/pricing/source-setting', setting)).data;
}

export async function fetchExternalPricing(): Promise<{ results: Record<string, { status: string; message?: string }> }> {
    return (await axios.post('/api/v1/admin/pricing/fetch')).data;
}

export async function fetchPricingHistory(filters: PricingHistoryFilter): Promise<PricingHistory> {
    return (await axios.get<PricingHistory>('/api/v1/admin/pricing/history', { params: filters })).data;
}

export async function publishPricingSnapshot(time: string, reason: string, idempotencyKey: string): Promise<void> {
    await axios.post('/api/v1/admin/pricing/publish', { time, reason, idempotency_key: idempotencyKey });
}

export async function republishPricingSnapshot(id: number, time: string, reason: string, idempotencyKey: string): Promise<void> {
    await axios.post(`/api/v1/admin/pricing/republish/${id}`, { time, reason, idempotency_key: idempotencyKey });
}
