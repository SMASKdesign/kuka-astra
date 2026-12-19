import type { PricingSchedule } from '../pricingApi';

/** next_run_at is a derived display value, not an edited schedule setting. */
export function sameScheduleSettings(left: PricingSchedule, right: PricingSchedule): boolean {
    const { next_run_at: _leftNext, ...leftSettings } = left;
    const { next_run_at: _rightNext, ...rightSettings } = right;
    return JSON.stringify(leftSettings) === JSON.stringify(rightSettings);
}

export type PublishBlocker = 'permission' | 'busy' | 'priceUnsaved' | 'scheduleUnsaved'
    | 'sourceUnsaved' | 'refreshFailed' | 'missingSaved' | 'noChanges';

export function publishBlockers(input: {
    canPublish: boolean; busy: boolean; dirty: boolean; scheduleDirty: boolean;
    sourceDirty: boolean; refreshFailed: boolean; hasApprovedConfiguration: boolean;
    unpublishedConfiguration: boolean;
}): PublishBlocker[] {
    const reasons: PublishBlocker[] = [];
    if (!input.canPublish) reasons.push('permission');
    if (input.busy) reasons.push('busy');
    if (input.dirty) reasons.push('priceUnsaved');
    if (input.scheduleDirty) reasons.push('scheduleUnsaved');
    if (input.sourceDirty) reasons.push('sourceUnsaved');
    if (input.refreshFailed) reasons.push('refreshFailed');
    if (!input.hasApprovedConfiguration) reasons.push('missingSaved');
    if (!input.unpublishedConfiguration && reasons.length === 0) reasons.push('noChanges');
    return reasons;
}
