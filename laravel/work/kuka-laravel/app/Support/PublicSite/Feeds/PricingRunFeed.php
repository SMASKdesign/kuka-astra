<?php

namespace App\Support\PublicSite\Feeds;

use App\Models\Metal;
use App\Services\Pricing\PricingConfigurationSchema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Read only immutable, published pricing runs; never read draft formula settings. */
final class PricingRunFeed
{
    public function latest(Metal $metal): ?object
    {
        if (!$metal->getConnection()->getSchemaBuilder()->hasTable('pricing_runs')) {
            return null;
        }

        return $metal->getConnection()->table('pricing_runs')->where('metal_id', $metal->id)
            ->whereNotNull('published_at')->orderByDesc('published_at')->orderByDesc('id')->first();
    }

    public function previousMorning(Metal $metal, object $current): ?object
    {
        $date = Carbon::parse($current->display_at ?? $current->published_at, 'UTC')->timezone('Asia/Tokyo')->toDateString();
        if (!empty($current->public_snapshot_id)) {
            $previousDate = Carbon::parse($date, 'Asia/Tokyo')->subDay()->toDateString();
            $baseline = $metal->getConnection()->table('pricing_daily_baselines')
                ->where('metal_id', $metal->id)->where('price_date', $previousDate)->first();
            return $baseline === null ? null : $metal->getConnection()->table('pricing_runs')
                ->where('metal_id', $metal->id)->where('public_snapshot_id', $baseline->public_snapshot_id)->first();
        }

        return $metal->getConnection()->table('pricing_runs')->where('metal_id', $metal->id)
            ->whereNotNull('published_at')->whereNotNull('morning_date')->where('morning_date', '<', $date)
            ->orderByDesc('morning_date')->orderBy('id')->first();
    }

    /** @return list<array{date: string, price: int}> */
    public function mornings(Metal $metal): array
    {
        $latest = $this->latest($metal);
        if ($latest && !empty($latest->public_snapshot_id)) {
            return $metal->getConnection()->table('pricing_daily_baselines')->where('metal_id', $metal->id)
                ->orderByDesc('price_date')->limit(7)->get()->reverse()->map(fn ($row) => [
                    'date' => substr((string) $row->price_date, 0, 10), 'price' => (int) $row->baseline,
                ])->values()->all();
        }
        return $metal->getConnection()->table('pricing_runs')->where('metal_id', $metal->id)
            ->whereNotNull('published_at')->whereNotNull('morning_date')->orderByDesc('morning_date')
            ->limit(7)->get()->reverse()->map(fn ($run) => [
                'date' => substr((string) $run->morning_date, 0, 10), 'price' => (int) $run->baseline,
            ])->values()->all();
    }

    public function prices(?object $run): array
    {
        return $run === null ? [] : json_decode($run->prices, true, flags: JSON_THROW_ON_ERROR);
    }

    /** Published snapshot row, normalized so v1 and v2 readers share one contract. */
    public function snapshotMetal(object $run, string $metalCode): array
    {
        if (! empty($run->public_snapshot_id)) {
            $snapshot = DB::table('pricing_public_snapshots')->where('id', $run->public_snapshot_id)->first();
            if ($snapshot) {
                $metals = json_decode($snapshot->metals, true, 512, JSON_THROW_ON_ERROR);
                if (isset($metals[$metalCode])) return $metals[$metalCode];
            }
        }
        $configuration = json_decode($run->configuration, true, 512, JSON_THROW_ON_ERROR);
        return [
            'public_base' => (string) $run->baseline,
            'auto_base' => (string) $run->baseline,
            'manual_base' => null,
            'selected_base' => 'auto',
            'configuration' => $configuration,
            'prices' => $this->prices($run),
        ];
    }

    public function tier(array $metal, string $tier): array
    {
        if (isset($metal['tiers'][$tier])) return $metal['tiers'][$tier];
        $configuration = PricingConfigurationSchema::toV2($metal['configuration']);
        return [
            'auto_base' => $metal['auto_base'], 'manual_base' => $metal['manual_base'],
            'selected_base' => $metal['selected_base'], 'public_base' => $metal['public_base'],
            'is_public' => (bool) $configuration['categories'][$tier]['is_public'],
            'prices' => $metal['prices'][$tier] ?? [],
        ];
    }

    /** Most recent prior configured-day baseline; gaps never become artificial zeroes. */
    public function previousTier(Metal $metal, string $tier, object $current): ?array
    {
        if (! $metal->getConnection()->getSchemaBuilder()->hasTable('pricing_tier_daily_baselines')) return null;
        $date = Carbon::parse($current->display_at ?? $current->published_at, 'UTC')
            ->timezone('Asia/Tokyo')->toDateString();
        $baseline = $metal->getConnection()->table('pricing_tier_daily_baselines')
            ->where('metal_id', $metal->id)->where('tier_key', $tier)->where('price_date', '<', $date)
            ->orderByDesc('price_date')->orderByDesc('id')->first();
        if (! $baseline) return null;
        $snapshot = $metal->getConnection()->table('pricing_public_snapshots')
            ->where('id', $baseline->public_snapshot_id)->first();
        if (! $snapshot) return null;
        $metals = json_decode($snapshot->metals, true, 512, JSON_THROW_ON_ERROR);
        if (! isset($metals[$metal->code])) return null;
        return ['baseline' => $baseline, 'tier' => $this->tier($metals[$metal->code], $tier)];
    }

    /** @return list<array{date: string, price: int}> */
    public function tierMornings(Metal $metal, string $tier): array
    {
        if (! $metal->getConnection()->getSchemaBuilder()->hasTable('pricing_tier_daily_baselines')) {
            return $tier === 'business' ? $this->mornings($metal) : [];
        }
        $rows = $metal->getConnection()->table('pricing_tier_daily_baselines')
            ->where('metal_id', $metal->id)->where('tier_key', $tier)
            ->orderByDesc('price_date')->limit(7)->get();
        if ($rows->isEmpty() && $tier === 'business') {
            return $this->mornings($metal);
        }
        return $rows->reverse()->map(fn ($row) => [
                'date' => substr((string) $row->price_date, 0, 10), 'price' => (int) $row->baseline,
            ])->values()->all();
    }
}
