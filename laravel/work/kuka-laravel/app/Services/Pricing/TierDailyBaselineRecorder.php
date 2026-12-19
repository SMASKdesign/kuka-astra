<?php

namespace App\Services\Pricing;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Write boundary for tier daily baselines.
 *
 * Only a confirmed scheduled snapshot at the first configured slot can enter
 * tier history; manual/republish operations and later slots are rejected
 * without writes.
 */
final class TierDailyBaselineRecorder
{
    /**
     * @param array<int, array<string, int>> $baselines metal_id => tier => value
     */
    public function capture(int $snapshotId, CarbonImmutable $displayAt, string $slotKey, array $baselines): bool
    {
        $snapshot = DB::table('pricing_public_snapshots')->where('id', $snapshotId)->first();
        if (! $snapshot || $snapshot->mode !== 'scheduled') {
            return false;
        }

        $schedule = DB::table('pricing_schedules')->where('id', 1)->first();
        if (! $schedule || ! (bool) $schedule->enabled) {
            return false;
        }
        $weekdays = json_decode($schedule->weekdays, true, 512, JSON_THROW_ON_ERROR);
        $times = json_decode($schedule->times, true, 512, JSON_THROW_ON_ERROR);
        sort($times);
        $displayAt = $displayAt->setTimezone('Asia/Tokyo')->startOfMinute();
        $expectedSlot = $displayAt->toDateString().':'.($times[0] ?? '');
        if (! in_array($displayAt->dayOfWeek, $weekdays, true)
            || $times === [] || $displayAt->format('H:i') !== $times[0] || $slotKey !== $expectedSlot) {
            return false;
        }

        foreach ($baselines as $metalId => $tiers) {
            if (! is_int($metalId) && ! ctype_digit((string) $metalId)) {
                throw new InvalidArgumentException('Tier baseline metal id is invalid.');
            }
            if (array_keys($tiers) !== PricingConfigurationSchema::TIERS) {
                throw new InvalidArgumentException('All three tier baselines are required in canonical order.');
            }
            foreach ($tiers as $value) {
                if (! is_int($value) || $value < 0) {
                    throw new InvalidArgumentException('Tier baseline must be a non-negative integer.');
                }
            }
        }

        DB::transaction(function () use ($snapshotId, $displayAt, $slotKey, $baselines): void {
            foreach ($baselines as $metalId => $tiers) {
                foreach ($tiers as $tier => $baseline) {
                    $previous = DB::table('pricing_tier_daily_baselines')
                        ->where('metal_id', $metalId)->where('tier_key', $tier)
                        ->where('price_date', '<', $displayAt->toDateString())
                        ->orderByDesc('price_date')->orderByDesc('id')->first();
                    DB::table('pricing_tier_daily_baselines')->insertOrIgnore([
                        'price_date' => $displayAt->toDateString(),
                        'metal_id' => $metalId,
                        'tier_key' => $tier,
                        'public_snapshot_id' => $snapshotId,
                        'baseline' => $baseline,
                        'previous_baseline_id' => $previous?->id,
                        'captured_slot_key' => $slotKey,
                        'created_at' => now(),
                    ]);
                }
            }
        }, 3);

        return true;
    }
}
