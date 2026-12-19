<?php

namespace App\Services\Pricing;

use App\Models\Metal;
use App\Models\User;
use App\Services\PriceCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** Minute-cron driven slot state. No long-running PHP worker or exact-minute dependency. */
final class PricingSlotScheduler
{
    public function __construct(private PricingService $pricing, private PricingUpdater $updater,
        private PublicSnapshotService $snapshots, private PriceCalculator $calculator,
        private PricingSourceSettingService $sourceSetting) {}

    public function runDue(): array
    {
        $now = CarbonImmutable::now('Asia/Tokyo');
        // Recovery is confined to its JST calendar day, even before today's first slot.
        DB::table('pricing_update_slots')->where('due_at', '<', $now->startOfDay()->utc()->format('Y-m-d H:i:s'))
            ->whereNotIn('status', ['COMPLETE', 'SUPERSEDED'])
            ->update(['status' => 'SUPERSEDED', 'updated_at' => now()]);
        $schedule = $this->pricing->schedule();
        if (!$schedule['enabled']) return [];
        $slots = collect([$now->toDateString(), $now->addDay()->toDateString()])
            ->filter(fn ($date) => in_array(CarbonImmutable::parse($date, 'Asia/Tokyo')->dayOfWeek,
                $schedule['weekdays'], true))
            ->flatMap(fn ($date) => collect($schedule['times'])->map(fn ($time) => CarbonImmutable::parse($date.' '.$time, 'Asia/Tokyo')))
            ->sort()->values();
        $due = $slots->filter(fn ($time) => $now->greaterThanOrEqualTo($time->subMinutes(3)))->last();
        if (!$due) return [];
        $key = $due->format('Y-m-d:H:i');
        $row = DB::table('pricing_update_slots')->where('slot_key', $key)->first();
        if (!$row) {
            $frozenSource = $this->sourceSetting->freeze();
            DB::table('pricing_update_slots')->where('status', '!=', 'COMPLETE')
                ->where('status', '!=', 'SUPERSEDED')
                ->where('due_at', '>=', $due->startOfDay()->utc()->format('Y-m-d H:i:s'))
                ->where('due_at', '<', $due->addDay()->startOfDay()->utc()->format('Y-m-d H:i:s'))
                ->update(['status' => 'SUPERSEDED', 'updated_at' => now()]);
            DB::table('pricing_update_slots')->insertOrIgnore([
                'slot_key' => $key, 'due_at' => $due->utc()->format('Y-m-d H:i:s'),
                'status' => 'CHECKING', 'attempts' => 0, 'readings' => '{}', 'confirmed' => '{}',
                'source_plan' => json_encode($frozenSource['plan'], JSON_THROW_ON_ERROR),
                'source_setting_version' => $frozenSource['version'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $row = DB::table('pricing_update_slots')->where('slot_key', $key)->first();
        }
        if (in_array($row->status, ['COMPLETE', 'SUPERSEDED'], true)) return [];
        // A pre-feature active slot has no stored plan and keeps the historical Tanaka/NetJapan split.
        $sourcePlan = $row->source_plan
            ? json_decode($row->source_plan, true, 512, JSON_THROW_ON_ERROR)
            : $this->sourceSetting->plan(PricingSourceSettingService::TANAKA);
        $sourceSettingVersion = (int) ($row->source_setting_version ?? 0);
        $confirmed = json_decode($row->confirmed, true, 512, JSON_THROW_ON_ERROR);
        $readings = json_decode($row->readings, true, 512, JSON_THROW_ON_ERROR);
        if (count($confirmed) < 4 && (!$row->next_attempt_at || $now->utc()->greaterThanOrEqualTo(CarbonImmutable::parse($row->next_attempt_at, 'UTC')))) {
            $missing = array_values(array_diff(PublicSnapshotService::CODES, array_keys($confirmed)));
            $results = $this->updater->readQuotes($missing, $sourcePlan, $sourceSettingVersion);
            foreach ($missing as $code) {
                $result = $results[$code] ?? ['status' => 'failed', 'message' => '金属が取得対象にありません。'];
                if ($result['status'] !== 'success') {
                    $readings[$code] = ['price' => null, 'quote' => null, 'count' => 0, 'error' => $result['message'] ?? '取得失敗'];
                    continue;
                }
                $quote = $result['quote'];
                // Match the latest two valid independent reads, not an old majority.
                $prior = $readings[$code] ?? null;
                $count = $prior && $prior['price'] === (string) $quote['price']
                    && ($prior['quote']['source'] ?? null) === $quote['source']
                    && (int) ($prior['quote']['source_setting_version'] ?? -1) === (int) $quote['source_setting_version']
                    && ($prior['quote']['metal_code'] ?? null) === $quote['metal_code']
                    && $prior['quote']['source_published_at'] === $quote['source_published_at']
                    ? $prior['count'] + 1 : 1;
                $readings[$code] = ['price' => (string) $quote['price'], 'quote' => $quote, 'count' => $count];
                if ($count >= 2) $confirmed[$code] = $quote;
            }
            $attempts = (int) $row->attempts + 1;
            $status = count($confirmed) === 4 ? 'READY' : ($attempts >= 10 ? 'RECOVERING' : 'CHECKING');
            $next = $status === 'RECOVERING' ? $now->addMinutes(15)
                : ($now->format('Y-m-d H:i') === $due->subMinutes(3)->format('Y-m-d H:i')
                    ? $due->subMinute() : $now->addMinute());
            DB::table('pricing_update_slots')->where('id', $row->id)->update([
                'attempts' => $attempts, 'readings' => json_encode($readings, JSON_THROW_ON_ERROR),
                'confirmed' => json_encode($confirmed, JSON_THROW_ON_ERROR), 'status' => $status,
                'last_attempt_at' => $now->utc()->format('Y-m-d H:i:s'),
                'next_attempt_at' => $next->utc()->format('Y-m-d H:i:s'), 'updated_at' => now(),
            ]);
            $row->status = $status;
            if ($status === 'READY') {
                foreach (PublicSnapshotService::CODES as $code) {
                    $metal = Metal::query()->where('code', $code)->first();
                    if (!$metal) continue;
                    // Only one confirmed quote per metal and slot, never every retry read.
                    $this->pricing->recordQuote($metal, $confirmed[$code],
                        $sourcePlan[$code], $sourceSettingVersion);
                    $config = $this->pricing->configurationV2($metal);
                    if ($config['approved']) {
                        $autoBaselines = $this->pricing->automaticBaselines($config['approved'],
                            (string) $confirmed[$code]['price']);
                        DB::table('pricing_configurations')->where('metal_id', $metal->id)
                            ->update([
                                'auto_baseline' => $autoBaselines['business'],
                                'auto_baselines' => json_encode($autoBaselines, JSON_THROW_ON_ERROR),
                                'last_error' => null,
                                'updated_at' => now(),
                            ]);
                    }
                }
            }
        }
        if ($row->status !== 'READY' || $now->lessThan($due)) {
            return ['slot' => ['status' => $row->status, 'attempts' => (int) ($attempts ?? $row->attempts)]];
        }
        try {
            $actor = User::query()->firstOrCreate(['username' => 'price-bot'],
                ['name' => '価格取得ボット', 'password' => Str::random(48), 'is_active' => false]);
            $snapshot = $this->snapshots->publish($confirmed, 'scheduled', $due,
                'scheduled:'.$key, $actor, '設定時刻の価格更新');
            DB::table('pricing_update_slots')->where('id', $row->id)->update([
                'status' => 'COMPLETE', 'public_snapshot_id' => $snapshot['id'], 'updated_at' => now(),
            ]);
            return ['slot' => ['status' => 'success', 'snapshot_id' => $snapshot['id']]];
        } catch (Throwable $error) {
            DB::table('pricing_update_slots')->where('id', $row->id)->update([
                'status' => 'RECOVERING', 'readings' => '{}', 'confirmed' => '{}',
                'next_attempt_at' => $now->addMinutes(15)->utc()->format('Y-m-d H:i:s'),
                'updated_at' => now(),
            ]);
            return ['slot' => ['status' => 'failed', 'message' => mb_substr($error->getMessage(), 0, 255)]];
        }
    }
}
