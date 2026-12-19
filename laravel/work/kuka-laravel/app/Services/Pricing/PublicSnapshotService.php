<?php

namespace App\Services\Pricing;

use App\Models\Metal;
use App\Models\User;
use App\Services\PriceCalculator;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Atomic four-metal, three-tier publication boundary. */
final class PublicSnapshotService
{
    public const CODES = ['GOLD', 'SILVER', 'PLATINUM', 'PALLADIUM'];

    public function __construct(
        private PricingService $pricing,
        private PriceCalculator $calculator,
        private AuditLogger $audit,
        private TierDailyBaselineRecorder $tierBaselines,
        private MetalDisplaySettingsService $display,
    ) {}

    /** @param array<string, array<string, mixed>> $quotes */
    public function publish(array $quotes, string $mode, CarbonImmutable $displayAt, string $runKey,
        ?User $actor, string $reason, ?int $republishedFrom = null): array
    {
        if (! in_array($mode, ['scheduled', 'manual', 'republish'], true) || $reason === ''
            || $runKey === '' || strlen($runKey) > 191) {
            throw ValidationException::withMessages(['snapshot' => '公開条件が不正です。']);
        }

        return DB::transaction(function () use ($quotes, $mode, $displayAt, $runKey, $actor, $reason, $republishedFrom): array {
            $existing = DB::table('pricing_public_snapshots')->where('run_key', $runKey)->first();
            if ($existing) {
                return (array) $existing;
            }

            $metals = Metal::query()->whereIn('code', self::CODES)->where('is_active', true)->get()->keyBy('code');
            if ($metals->count() !== 4) {
                throw ValidationException::withMessages(['snapshot' => '4金属が揃っていないため公開しません。']);
            }

            $rows = [];
            $configurationVersions = [];
            $priorPublic = DB::table('pricing_public_snapshots')->orderByDesc('id')->first();
            $priorMetals = $priorPublic ? json_decode($priorPublic->metals, true, 512, JSON_THROW_ON_ERROR) : [];

            if ($republishedFrom !== null) {
                $prior = DB::table('pricing_public_snapshots')->where('id', $republishedFrom)->first();
                if (! $prior) {
                    throw ValidationException::withMessages(['snapshot' => '再公開元が見つかりません。']);
                }
                $rows = $this->normalizeSnapshotRows(json_decode($prior->metals, true, 512, JSON_THROW_ON_ERROR));
                $configurationVersions = $prior->configuration_versions
                    ? json_decode($prior->configuration_versions, true, 512, JSON_THROW_ON_ERROR) : [];
                foreach ($rows as &$entry) {
                    $entry['public_display_at'] = $displayAt->utc()->format('Y-m-d H:i:s');
                }
                unset($entry);
            } else {
                // Canonical code order is also the lock order.
                foreach (self::CODES as $code) {
                    $metal = $metals[$code];
                    $saved = DB::table('pricing_configurations')->where('metal_id', $metal->id)->lockForUpdate()->first();
                    if (! $saved?->approved) {
                        throw ValidationException::withMessages(['configuration' => "{$code}の保存済み設定がありません。"]);
                    }
                    $configurationVersions[$code] = (int) $saved->version;
                    $config = $this->pricing->validateConfigurationV2($metal,
                        json_decode($saved->approved, true, 512, JSON_THROW_ON_ERROR));
                    $quote = $quotes[$code] ?? null;
                    $quoteSource = $quote['source'] ?? '';
                    $sourceMatches = $mode === 'scheduled'
                        ? $this->pricing->supportsSource($metal, $quoteSource)
                        : $quoteSource === $this->pricing->source($metal);
                    $currentSourceVersion = $this->pricing->sourceSettingVersion();
                    $versionMatches = ($metal->code === 'PALLADIUM' && $quoteSource === PricingSourceSettingService::NETJAPAN) || $mode === 'scheduled'
                        || ($currentSourceVersion === 0
                            ? in_array($quote['source_setting_version'] ?? null, [null, 0], true)
                            : (int) ($quote['source_setting_version'] ?? -1) === $currentSourceVersion);
                    if (! $quote || ! $sourceMatches || ! $versionMatches
                        || ! isset($quote['price'], $quote['source_published_at'], $quote['fetched_at'])) {
                        throw ValidationException::withMessages(['quote' => "{$code}の確認済み外部価格がありません。"]);
                    }

                    $autoBaselines = $this->pricing->automaticBaselines($config, (string) $quote['price']);
                    $tiers = [];
                    foreach (PricingConfigurationSchema::TIERS as $tier) {
                        $category = $config['categories'][$tier];
                        $auto = $autoBaselines[$tier];
                        $priorTier = $this->snapshotTier($priorMetals[$code] ?? null, $tier);
                        $scheduledManualHold = $mode === 'scheduled'
                            && $category['baseline']['mode'] === 'manual';
                        if ($scheduledManualHold) {
                            if (! $priorTier || ($priorTier['selected_base'] ?? null) !== 'manual') {
                                throw ValidationException::withMessages([
                                    'snapshot' => "{$code}・{$tier}の手動価格は担当者の公開操作が必要です。",
                                ]);
                            }
                        }

                        $selected = $scheduledManualHold
                            ? (string) $priorTier['public_base']
                            : ($category['baseline']['mode'] === 'manual'
                                ? (string) $category['baseline']['manual_price'] : $auto);
                        $prices = [];
                        if ($category['enabled']) {
                            foreach ($category['items'] as $item) {
                                if (! $item['is_published']) continue;
                                $reference = $item['x_source'] === 'kuka' ? $selected : (string) $quote['price'];
                                $calculated = $this->calculator->calculate($reference,
                                    $item['coefficient'], $item['adjustment']);
                                $legacy = str_starts_with($item['key'], 'legacy:')
                                    ? DB::table('purities')->where('metal_id', $metal->id)
                                        ->where('id', substr($item['key'], 7))->first() : null;
                                $prices[] = array_merge($item, [
                                    'code' => $legacy?->code ?? $item['display_name'],
                                    'is_representative' => (bool) ($legacy?->is_representative ?? false),
                                    'calculated_price' => $calculated,
                                    'selected_value' => $item['value_mode'],
                                    'price' => $item['value_mode'] === 'manual' ? (string) $item['manual_price'] : $calculated,
                                    'reference_price' => $reference,
                                ]);
                            }
                            if ($prices === []) {
                                throw ValidationException::withMessages([
                                    'configuration' => "{$code}・{$tier}の有効区分に公開品位がありません。",
                                ]);
                            }
                        }
                        $tiers[$tier] = [
                            'auto_base' => $auto,
                            'manual_base' => $category['baseline']['manual_price'],
                            'selected_base' => $category['baseline']['mode'],
                            'public_base' => $selected,
                            'is_public' => (bool) $category['is_public'],
                            'prices' => $prices,
                        ];
                    }

                    // Top-level values are the v1 compatibility view.
                    $rows[$code] = [
                        'auto_base' => $tiers['business']['auto_base'],
                        'manual_base' => $tiers['business']['manual_base'],
                        'selected_base' => $tiers['business']['selected_base'],
                        'public_base' => $tiers['business']['public_base'],
                        'external_price' => (string) $quote['price'],
                        'source' => $quote['source'],
                        'source_setting_version' => $quote['source_setting_version'] ?? null,
                        'source_published_at' => $quote['source_published_at'],
                        'fetched_at' => $quote['fetched_at'],
                        'configuration' => $config,
                        'prices' => array_map(fn (array $tier): array => $tier['prices'], $tiers),
                        'tiers' => $tiers,
                        'public_display_at' => $displayAt->utc()->format('Y-m-d H:i:s'),
                    ];
                }
            }

            if (array_keys($rows) !== self::CODES) {
                throw ValidationException::withMessages(['snapshot' => '再公開データに4金属が揃っていません。']);
            }

            $now = CarbonImmutable::now('Asia/Tokyo');
            $displayUtc = $displayAt->utc()->format('Y-m-d H:i:s');
            $publishedUtc = $now->utc()->format('Y-m-d H:i:s');
            $id = DB::table('pricing_public_snapshots')->insertGetId([
                'run_key' => $runKey, 'mode' => $mode, 'display_at' => $displayUtc,
                'published_at' => $publishedUtc, 'published_by' => $actor?->id,
                'republished_from' => $republishedFrom,
                'metals' => json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'reason' => $reason, 'schema_version' => PricingConfigurationSchema::VERSION,
                'configuration_versions' => json_encode($configurationVersions, JSON_THROW_ON_ERROR),
            ]);

            $tierBaselineValues = [];
            foreach (self::CODES as $code) {
                $metal = $metals[$code];
                $row = $rows[$code];
                $tierBaselineValues[$metal->id] = [];
                foreach (PricingConfigurationSchema::TIERS as $tier) {
                    $tierBaselineValues[$metal->id][$tier] = (int) $row['tiers'][$tier]['public_base'];
                }
                DB::table('pricing_runs')->insert([
                    'metal_id' => $metal->id, 'run_key' => $runKey.':'.$metal->id,
                    'source' => $row['source'], 'source_published_at' => $row['source_published_at'],
                    'fetched_at' => $row['fetched_at'], 'external_price' => $row['external_price'],
                    'baseline' => $row['tiers']['business']['public_base'],
                    'configuration' => json_encode($row['configuration'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'prices' => json_encode($row['prices'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'published_at' => $publishedUtc, 'display_at' => $row['public_display_at'] ?? $displayUtc,
                    'published_by' => $actor?->id, 'mode' => $mode, 'morning_date' => null,
                    'public_snapshot_id' => $id, 'schema_version' => PricingConfigurationSchema::VERSION,
                    'configuration_version' => $configurationVersions[$code] ?? null,
                ]);
            }

            $slotKey = $displayAt->setTimezone('Asia/Tokyo')->format('Y-m-d:H:i');
            $captured = $this->tierBaselines->capture($id, $displayAt, $slotKey, $tierBaselineValues);
            if ($captured) {
                foreach (self::CODES as $code) {
                    $metal = $metals[$code];
                    DB::table('pricing_daily_baselines')->insertOrIgnore([
                        'price_date' => $displayAt->toDateString(), 'metal_id' => $metal->id,
                        'public_snapshot_id' => $id,
                        'baseline' => $rows[$code]['tiers']['business']['public_base'],
                    ]);
                }
            }

            // A normal price publication is the single public commit boundary for any saved
            // metal visibility/order draft. Republishing historical prices must not promote a
            // later display draft.
            if ($mode !== 'republish') {
                $this->display->publishDraftsWithinTransaction($actor);
            }

            $this->audit->record('pricing.snapshot_published', $actor, null, [],
                ['snapshot_id' => $id, 'metals' => $rows], ['mode' => $mode, 'reason' => $reason]);

            return (array) DB::table('pricing_public_snapshots')->where('id', $id)->first();
        }, 3);
    }

    /** Normalize historical v1 snapshots at the read/republication boundary. */
    private function normalizeSnapshotRows(array $rows): array
    {
        foreach ($rows as &$row) {
            if (isset($row['tiers'])) continue;
            $configuration = PricingConfigurationSchema::toV2($row['configuration']);
            $tiers = [];
            foreach (PricingConfigurationSchema::TIERS as $tier) {
                $tiers[$tier] = [
                    'auto_base' => $row['auto_base'], 'manual_base' => $row['manual_base'],
                    'selected_base' => $row['selected_base'], 'public_base' => $row['public_base'],
                    'is_public' => (bool) $configuration['categories'][$tier]['is_public'],
                    'prices' => $row['prices'][$tier] ?? [],
                ];
            }
            $row['configuration'] = $configuration;
            $row['tiers'] = $tiers;
        }
        unset($row);
        return $rows;
    }

    private function snapshotTier(?array $metal, string $tier): ?array
    {
        if ($metal === null) return null;
        if (isset($metal['tiers'][$tier])) return $metal['tiers'][$tier];
        if (! isset($metal['public_base'])) return null;
        $configuration = PricingConfigurationSchema::toV2($metal['configuration']);
        return [
            'auto_base' => $metal['auto_base'], 'manual_base' => $metal['manual_base'],
            'selected_base' => $metal['selected_base'], 'public_base' => $metal['public_base'],
            'is_public' => (bool) $configuration['categories'][$tier]['is_public'],
            'prices' => $metal['prices'][$tier] ?? [],
        ];
    }
}
