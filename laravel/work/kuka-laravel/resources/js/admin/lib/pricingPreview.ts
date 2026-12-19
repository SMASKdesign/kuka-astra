import { calculatePreview } from './price.ts';
import type { PricingCategory, PricingConfiguration } from '../pricingApi.ts';

type Formula = { coefficient: string; adjustment: string };

export function normalizeCoefficient(value: string): string | null {
    const normalized = String(value).trim();
    return /^\d{1,4}(?:\.\d{1,6})?$/.test(normalized) ? normalized : null;
}

export function normalizeSignedAdjustment(value: string): string | null {
    const normalized = String(value).trim();
    if (!/^[+-]?\d{1,8}$/.test(normalized)) return null;
    return normalized.startsWith('+') ? normalized.slice(1) : normalized;
}

export function baselinePreview(external: string | null, formula: Formula): number | null {
    const coefficient = normalizeCoefficient(formula.coefficient);
    const adjustment = normalizeSignedAdjustment(formula.adjustment);
    if (external === null || coefficient === null || adjustment === null) return null;
    const result = calculatePreview(external, coefficient, adjustment);
    return result !== null && result >= 0 && Number.isSafeInteger(result) ? result : null;
}

export function categoryPreview(external: string | null, baseline: Formula, row: Formula & { x_source: 'external' | 'kuka' }): number | null {
    const kuka = row.x_source === 'kuka' ? baselinePreview(external, baseline) : null;
    const reference = row.x_source === 'external' ? external : kuka === null ? null : String(kuka);
    return baselinePreview(reference, row);
}

/** Missing source means external for legacy configurations; invalid sources fail closed. */
export function tierBaselineReference(external: string | null, configuration: PricingConfiguration, tier: PricingCategory): string | null {
    const baseline = configuration.categories[tier].baseline;
    const source = baseline.x_source === undefined ? 'external' : baseline.x_source;
    if (source === 'external') return external;
    if (source !== 'business_auto' || tier === 'business') return null;
    const business = configuration.categories.business.baseline;
    if (business.x_source !== undefined && business.x_source !== 'external') return null;
    const value = baselinePreview(external, business);
    return value === null ? null : String(value);
}

export function tierBaselinePreview(external: string | null, configuration: PricingConfiguration, tier: PricingCategory): number | null {
    return baselinePreview(tierBaselineReference(external, configuration, tier), configuration.categories[tier].baseline);
}
