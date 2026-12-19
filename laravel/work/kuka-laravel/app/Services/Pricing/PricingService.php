<?php

namespace App\Services\Pricing;

use App\Models\Metal;
use App\Models\User;
use App\Services\PriceCalculator;
use App\Support\Audit\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PricingService
{
    public const CATEGORIES = ['business', 'general', 'sales'];

    public function __construct(private PriceCalculator $calculator, private AuditLogger $audit,
        private PricingSourceSettingService $sourceSetting) {}

    /** @param array<string,string>|null $sourcePlan */
    public function source(Metal $metal, ?array $sourcePlan = null): string
    {
        $plan = $sourcePlan ?? $this->sourceSetting->freeze()['plan'];

        return $plan[$metal->code] ?? throw ValidationException::withMessages([
            'source' => "{$metal->code}の価格取得元が設定されていません。",
        ]);
    }

    public function sourceSettingVersion(): int
    {
        return $this->sourceSetting->current()['version'];
    }

    public function supportsSource(Metal $metal, string $source): bool
    {
        return $metal->code === 'PALLADIUM'
            ? in_array($source, [PricingSourceSettingService::NETJAPAN, PricingSourceSettingService::APRE_MARKET], true)
            : in_array($source, [PricingSourceSettingService::TANAKA,
                PricingSourceSettingService::NETJAPAN_GENERAL, PricingSourceSettingService::APRE_MARKET], true);
    }

    public function configuration(Metal $metal): array
    {
        $row = DB::table('pricing_configurations')->where('metal_id', $metal->id)->first();
        if (! $row) {
            throw new HttpException(422, 'この金属の価格設定が初期化されていません。');
        }
        return array_merge((array) $row, [
            'draft' => $this->normalizeConfiguration(PricingConfigurationSchema::legacyView(
                json_decode($row->draft, true, 512, JSON_THROW_ON_ERROR)
            )),
            'approved' => $row->approved ? $this->normalizeConfiguration(PricingConfigurationSchema::legacyView(
                json_decode($row->approved, true, 512, JSON_THROW_ON_ERROR)
            )) : null,
            'version' => (int) $row->version,
        ]);
    }

    /** Phase 1 storage view. Existing controllers intentionally keep using configuration(). */
    public function configurationV2(Metal $metal): array
    {
        $row = DB::table('pricing_configurations')->where('metal_id', $metal->id)->first();
        if (! $row) {
            throw new HttpException(422, 'この金属の価格設定が初期化されていません。');
        }

        return array_merge((array) $row, [
            'draft' => PricingConfigurationSchema::toV2(
                json_decode($row->draft, true, 512, JSON_THROW_ON_ERROR)
            ),
            'approved' => $row->approved ? PricingConfigurationSchema::toV2(
                json_decode($row->approved, true, 512, JSON_THROW_ON_ERROR)
            ) : null,
            'version' => (int) $row->version,
        ]);
    }

    public function schedule(): array
    {
        $row = DB::table('pricing_schedules')->where('id', 1)->first();
        $weekdays = json_decode($row->weekdays, true, 512, JSON_THROW_ON_ERROR);
        $times = json_decode($row->times, true, 512, JSON_THROW_ON_ERROR);
        $enabled = (bool) $row->enabled;
        return [
            'weekdays' => $weekdays,
            'times' => $times,
            'enabled' => $enabled,
            'version' => (int) $row->version,
            'next_run_at' => $this->nextRunAt($weekdays, $times, $enabled)?->toIso8601String(),
        ];
    }

    /** @param array<int, int> $weekdays @param array<int, string> $times */
    public function nextRunAt(array $weekdays, array $times, bool $enabled,
        ?CarbonImmutable $now = null): ?CarbonImmutable
    {
        if (! $enabled || $weekdays === [] || $times === []) {
            return null;
        }
        $now = ($now ?? CarbonImmutable::now('Asia/Tokyo'))->setTimezone('Asia/Tokyo')->startOfMinute();
        sort($weekdays, SORT_NUMERIC);
        sort($times);
        for ($offset = 0; $offset <= 7; $offset++) {
            $date = $now->startOfDay()->addDays($offset);
            if (! in_array($date->dayOfWeek, $weekdays, true)) {
                continue;
            }
            foreach ($times as $time) {
                $candidate = CarbonImmutable::parse($date->toDateString().' '.$time, 'Asia/Tokyo');
                if ($candidate->greaterThanOrEqualTo($now)) {
                    return $candidate;
                }
            }
        }
        return null;
    }

    public function saveSchedule(array $payload, User $actor): array
    {
        $valid = Validator::make($payload, [
            'version' => ['required', 'integer', 'min:1'], 'enabled' => ['required', 'boolean'],
            'weekdays' => ['required', 'array', 'min:1', 'max:7'],
            'weekdays.*' => ['required', 'integer', 'between:0,6', 'distinct:strict'],
            'times' => ['required', 'array', 'min:1', 'max:48'],
            'times.*' => ['required', 'string', 'regex:/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', 'distinct'],
        ])->validate();
        sort($valid['weekdays'], SORT_NUMERIC);
        sort($valid['times']);
        return DB::transaction(function () use ($valid, $actor): array {
            $row = DB::table('pricing_schedules')->where('id', 1)->lockForUpdate()->first();
            $this->checkVersion((int) $row->version, (int) $valid['version']);
            $before = $this->schedule();
            if ($valid['enabled'] && DB::table('pricing_configurations')->join('metals', 'metals.id', '=', 'pricing_configurations.metal_id')
                ->whereIn('metals.code', PublicSnapshotService::CODES)->whereNotNull('approved')->count() !== 4) {
                throw ValidationException::withMessages(['enabled' => '4金属の設定を保存してから有効にしてください。']);
            }
            DB::table('pricing_schedules')->where('id', 1)->update([
                'weekdays' => json_encode($valid['weekdays'], JSON_THROW_ON_ERROR),
                'times' => json_encode($valid['times'], JSON_THROW_ON_ERROR), 'enabled' => $valid['enabled'],
                'version' => $row->version + 1, 'updated_at' => now(),
            ]);
            $after = $this->schedule();
            $this->audit->record('pricing.schedule_saved', $actor, null, $before, $after);
            return $after;
        }, 3);
    }

    public function validateConfiguration(Metal $metal, array $config): array
    {
        $config = $this->normalizeConfiguration(PricingConfigurationSchema::legacyView($config));
        $rules = [
            'baseline' => ['required', 'array:coefficient,adjustment,mode,manual_price'],
            'baseline.coefficient' => ['required', 'string', 'regex:/^\d{1,4}(?:\.\d{1,6})?$/'],
            'baseline.adjustment' => ['required', 'string', 'regex:/^-?\d{1,8}$/'],
            'baseline.mode' => ['required', 'in:auto,manual'],
            'baseline.manual_price' => ['nullable', 'integer', 'min:0', 'max:999999999999999999'],
            'categories' => ['required', 'array:business,general,sales'],
        ];
        foreach (self::CATEGORIES as $category) {
            $prefix = 'categories.'.$category;
            $rules[$prefix] = ['required', 'array:enabled,items'];
            $rules[$prefix.'.enabled'] = ['required', 'boolean'];
            $rules[$prefix.'.items'] = ['present', 'array', 'max:100'];
            $rules[$prefix.'.items.*'] = ['array:key,display_name,note,coefficient,adjustment,x_source,is_published,sort_order,value_mode,manual_price'];
            $rules[$prefix.'.items.*.key'] = ['required', 'string', 'max:64', 'distinct:strict'];
            $rules[$prefix.'.items.*.display_name'] = ['required', 'string', 'max:255'];
            $rules[$prefix.'.items.*.note'] = ['present', 'nullable', 'string', 'max:500'];
            $rules[$prefix.'.items.*.coefficient'] = ['required', 'string', 'regex:/^\d{1,4}(?:\.\d{1,6})?$/'];
            $rules[$prefix.'.items.*.adjustment'] = ['required', 'string', 'regex:/^-?\d{1,8}$/'];
            $rules[$prefix.'.items.*.x_source'] = ['required', 'in:external,kuka'];
            $rules[$prefix.'.items.*.is_published'] = ['required', 'boolean'];
            $rules[$prefix.'.items.*.sort_order'] = ['required', 'integer', 'min:0', 'max:100000'];
            $rules[$prefix.'.items.*.value_mode'] = ['required', 'in:calculated,manual'];
            $rules[$prefix.'.items.*.manual_price'] = ['nullable', 'integer', 'min:0', 'max:999999999999999999'];
        }
        $valid = Validator::make($config, $rules, [
            'baseline.coefficient.regex' => 'KUKA基準価格の係数は0以上・小数6桁以内で入力してください。',
            'baseline.adjustment.regex' => 'KUKA基準価格の調整額は+/-を含む8桁以内の整数で入力してください。',
            'categories.*.items.*.coefficient.regex' => '品位の係数は0以上・小数6桁以内で入力してください。',
            'categories.*.items.*.adjustment.regex' => '品位の調整額は+/-を含む8桁以内の整数で入力してください。',
        ])->validate();
        if ($valid['baseline']['mode'] === 'manual' && $valid['baseline']['manual_price'] === null) {
            throw ValidationException::withMessages(['baseline.manual_price' => '手動基準価格を入力してください。']);
        }
        foreach (self::CATEGORIES as $category) {
            foreach ($valid['categories'][$category]['items'] as &$item) {
                $key = $item['key'];
                if (str_starts_with($key, 'legacy:')) {
                    $id = substr($key, 7);
                    if (! ctype_digit($id) || ! DB::table('purities')->where('id', $id)->where('metal_id', $metal->id)->exists()) {
                        throw ValidationException::withMessages(['configuration' => '別の金属の品位は使用できません。']);
                    }
                } elseif (! Str::isUuid($key)) {
                    throw ValidationException::withMessages(['configuration' => '新しい品位には固有の識別子が必要です。']);
                }
                $item['display_name'] = trim($item['display_name']);
                if ($item['display_name'] === '') {
                    throw ValidationException::withMessages(['configuration' => '品位名を入力してください。']);
                }
                $item['note'] = trim($item['note'] ?? '');
                $item['is_published'] = (bool) $item['is_published'];
                $item['sort_order'] = (int) $item['sort_order'];
                if ($item['is_published'] && $item['value_mode'] === 'manual' && $item['manual_price'] === null) {
                    throw ValidationException::withMessages(['configuration' => '手動を選択した品位には価格を入力してください。']);
                }
            }
            unset($item);
            $valid['categories'][$category]['enabled'] = (bool) $valid['categories'][$category]['enabled'];
            usort($valid['categories'][$category]['items'], fn ($a, $b) => $a['sort_order'] <=> $b['sort_order']);
        }
        return $valid;
    }

    /** Resolve automatic baselines in dependency order; manual/public values are never X. */
    public function automaticBaselines(array $config, string $external): array
    {
        $config = PricingConfigurationSchema::toV2($config);
        $values = [];
        foreach (PricingConfigurationSchema::TIERS as $tier) {
            $baseline = $config['categories'][$tier]['baseline'];
            $source = $this->baselineSource($baseline, $tier);
            $reference = $source === 'business_auto' ? $values['business'] : $external;
            $values[$tier] = $this->calculator->calculate($reference,
                $baseline['coefficient'], $baseline['adjustment']);
        }
        return $values;
    }

    private function baselineSource(array $baseline, string $tier): string
    {
        $source = array_key_exists('x_source', $baseline) ? $baseline['x_source'] : 'external';
        $allowed = $tier === 'business' ? ['external'] : ['external', 'business_auto'];
        if (! in_array($source, $allowed, true)) {
            throw ValidationException::withMessages([
                "categories.{$tier}.baseline.x_source" => '基準価格の参照元が不正です。業者は外部価格のみ選択できます。',
            ]);
        }
        return $source;
    }

    /** Validate the three independent tier settings without projecting them to v1. */
    public function validateConfigurationV2(Metal $metal, array $config): array
    {
        $config = PricingConfigurationSchema::toV2($config);
        $validated = $config;

        foreach (self::CATEGORIES as $tier) {
            $legacy = PricingConfigurationSchema::legacyView($config);
            $legacy['baseline'] = $config['categories'][$tier]['baseline'];
            $source = $this->baselineSource($legacy['baseline'], $tier);
            $explicitSource = array_key_exists('x_source', $legacy['baseline']);
            unset($legacy['baseline']['x_source']);
            $tierValidated = $this->validateConfiguration($metal, $legacy);
            // Absent legacy fields remain absent: reading/validating does not rewrite settings.
            if ($explicitSource) {
                $tierValidated['baseline']['x_source'] = $source;
            }
            $validated['categories'][$tier] = $tierValidated['categories'][$tier] + [
                'baseline' => $tierValidated['baseline'],
                'is_public' => (bool) $config['categories'][$tier]['is_public'],
            ];
            // Keep the canonical field order stable for hashes and review diffs.
            $validated['categories'][$tier] = [
                'enabled' => $validated['categories'][$tier]['enabled'],
                'is_public' => $validated['categories'][$tier]['is_public'],
                'baseline' => $validated['categories'][$tier]['baseline'],
                'items' => $validated['categories'][$tier]['items'],
            ];
        }

        $validated['schema_version'] = PricingConfigurationSchema::VERSION;

        return $validated;
    }

    public function saveDraft(Metal $metal, array $config, int $version, User $actor, string $reason): array
    {
        $config = $this->validateConfigurationV2($metal, $config);
        return DB::transaction(function () use ($metal, $config, $version, $actor, $reason): array {
            $row = DB::table('pricing_configurations')->where('metal_id', $metal->id)->lockForUpdate()->first();
            $this->checkVersion((int) $row->version, $version);
            $stored = $config;
            DB::table('pricing_configurations')->where('id', $row->id)->update([
                // Saved settings become eligible for a future slot, but saving never publishes.
                'draft' => $this->json($stored), 'approved' => $this->json($stored),
                'schema_version' => PricingConfigurationSchema::VERSION,
                'approved_by' => $actor->id, 'approved_at' => now(),
                'version' => $version + 1, 'updated_at' => now(),
            ]);
            $this->audit->record('pricing.draft_saved', $actor, $metal, json_decode($row->draft, true), $config, ['reason' => $reason]);
            return $this->configurationV2($metal);
        }, 3);
    }

    public function approveAndPublish(Metal $metal, array $config, int $version, User $actor, string $reason): array
    {
        $config = $this->validateConfiguration($metal, $config);
        return DB::transaction(function () use ($metal, $config, $version, $actor, $reason): array {
            $row = DB::table('pricing_configurations')->where('metal_id', $metal->id)->lockForUpdate()->first();
            $this->checkVersion((int) $row->version, $version);
            $quote = $this->latestQuote($metal);
            if (! $quote) {
                throw ValidationException::withMessages(['quote' => '本日の外部価格をまだ取得していません。取得後に公開してください。']);
            }
            $run = $this->publish($metal, $config, $quote, $actor, 'manual', 'manual:'.Str::uuid());
            $stored = PricingConfigurationSchema::toV2($config);
            DB::table('pricing_configurations')->where('id', $row->id)->update([
                'draft' => $this->json($stored), 'approved' => $this->json($stored), 'version' => $version + 1,
                'schema_version' => PricingConfigurationSchema::VERSION,
                'approved_by' => $actor->id, 'approved_at' => now(), 'last_error' => null, 'updated_at' => now(),
            ]);
            $this->audit->record('pricing.approved', $actor, $metal, $row->approved ? json_decode($row->approved, true) : [], $config, ['reason' => $reason, 'run_id' => $run['id']]);
            return $run;
        }, 3);
    }

    public function latestQuote(Metal $metal): ?array
    {
        $source = $this->source($metal);
        $query = DB::table('pricing_quotes')->where('metal_id', $metal->id)->where('source', $source);
        if ($metal->code !== 'PALLADIUM' || $source === PricingSourceSettingService::APRE_MARKET) {
            $version = $this->sourceSettingVersion();
            $query->where(function ($versions) use ($version): void {
                $versions->where('source_setting_version', $version);
                if ($version === 0) {
                    $versions->orWhereNull('source_setting_version');
                }
            });
        }
        $row = $query->orderByDesc('fetched_at')->orderByDesc('id')->first();
        return $row ? (array) $row : null;
    }

    public function recordQuote(Metal $metal, array $quote, ?string $expectedSource = null,
        ?int $expectedVersion = null): array
    {
        $quote = $this->validateQuote($metal, $quote, $expectedSource, $expectedVersion);
        $quote['id'] = DB::table('pricing_quotes')->insertGetId([
            'metal_id' => $metal->id, 'source' => $quote['source'], 'price' => $quote['price'],
            'source_published_at' => $quote['source_published_at'], 'fetched_at' => $quote['fetched_at'],
            'source_setting_version' => $quote['source_setting_version'], 'created_at' => now(),
        ]);
        return $quote;
    }

    public function recordFailure(Metal $metal, string $message): void
    {
        DB::table('pricing_configurations')->where('metal_id', $metal->id)->update(['last_error' => mb_substr($message, 0, 4000), 'updated_at' => now()]);
    }

    public function publish(Metal $metal, array $config, array $quote, ?User $actor, string $mode, string $runKey, ?string $morningDate = null): array
    {
        if (! in_array($mode, ['manual', 'scheduled'], true) || $runKey === '' || strlen($runKey) > 191) {
            throw ValidationException::withMessages(['mode' => '公開処理の識別情報が不正です。']);
        }
        return DB::transaction(function () use ($metal, $config, $quote, $actor, $mode, $runKey): array {
            // One metal lock serializes approval, all three categories, and the first morning snapshot.
            $locked = DB::table('pricing_configurations')->where('metal_id', $metal->id)->lockForUpdate()->first();
            if (! $locked) {
                throw ValidationException::withMessages(['configuration' => '価格設定がありません。']);
            }
            $existing = DB::table('pricing_runs')->where('run_key', $runKey)->first();
            if ($existing) {
                if ((int) $existing->metal_id !== (int) $metal->id) {
                    throw ValidationException::withMessages(['run_key' => '公開処理の識別子が別の金属と重複しています。']);
                }
                return $this->presentRun($existing);
            }
            if ($mode === 'scheduled') {
                if (! $locked->approved) {
                    throw ValidationException::withMessages(['configuration' => '公開用の設定がまだ確定されていません。']);
                }
                // Always read the approved revision under the lock, never the caller's stale draft.
                $config = json_decode($locked->approved, true, 512, JSON_THROW_ON_ERROR);
            }
            $config = $this->validateConfiguration($metal, $config);
            $quote = $this->validateQuote($metal, $quote);
            $baseline = $this->calculator->calculate($quote['price'], $config['baseline']['coefficient'], $config['baseline']['adjustment']);
            $prices = [];
            foreach (self::CATEGORIES as $category) {
                $prices[$category] = [];
                if (! $config['categories'][$category]['enabled']) {
                    continue;
                }
                foreach ($config['categories'][$category]['items'] as $item) {
                    if (! $item['is_published']) {
                        continue;
                    }
                    $reference = $item['x_source'] === 'kuka' ? $baseline : $quote['price'];
                    $legacy = str_starts_with($item['key'], 'legacy:')
                        ? DB::table('purities')->where('metal_id', $metal->id)->where('id', substr($item['key'], 7))->first() : null;
                    $prices[$category][] = array_merge($item, [
                        // The UUID key is internal identity. Published data keeps a semantic code.
                        'code' => $legacy?->code ?? $item['display_name'],
                        'is_representative' => (bool) ($legacy?->is_representative ?? false),
                        'price' => $this->calculator->calculate($reference, $item['coefficient'], $item['adjustment']),
                        'reference_price' => $reference,
                    ]);
                }
                if ($prices[$category] === []) {
                    throw ValidationException::withMessages(['configuration' => '有効な価格区分には公開する品位を1つ以上設定してください。']);
                }
            }
            $now = CarbonImmutable::now('Asia/Tokyo');
            $schedule = $this->schedule();
            $morning = $mode === 'scheduled'
                && $now->format('H:i') >= min($schedule['times']) && $now->hour < 12
                ? $now->toDateString() : null;
            if ($morning && DB::table('pricing_runs')->where('metal_id', $metal->id)->where('morning_date', $morning)->exists()) {
                $morning = null;
            }
            $id = DB::table('pricing_runs')->insertGetId([
                'metal_id' => $metal->id, 'run_key' => $runKey, 'source' => $quote['source'],
                'source_published_at' => $quote['source_published_at'], 'fetched_at' => $quote['fetched_at'],
                'external_price' => $quote['price'], 'baseline' => $baseline,
                'configuration' => $this->json($config), 'prices' => $this->json($prices),
                'published_at' => $now->utc()->format('Y-m-d H:i:s'), 'published_by' => $actor?->id, 'mode' => $mode, 'morning_date' => $morning,
                'schema_version' => (int) ($locked->schema_version ?? 1),
                'configuration_version' => (int) $locked->version,
            ]);
            DB::table('pricing_configurations')->where('metal_id', $metal->id)->update(['last_error' => null]);
            $this->audit->record('pricing.published', $actor, $metal, [], ['baseline' => $baseline, 'prices' => $prices], ['run_id' => $id, 'mode' => $mode, 'source' => $quote['source']]);
            return $this->presentRun(DB::table('pricing_runs')->where('id', $id)->first());
        }, 3);
    }

    public function presentRun(object|array $row): array
    {
        $run = (array) $row;
        foreach (['configuration', 'prices'] as $field) {
            $run[$field] = is_string($run[$field]) ? json_decode($run[$field], true, 512, JSON_THROW_ON_ERROR) : $run[$field];
        }
        foreach (['published_at', 'source_published_at', 'fetched_at'] as $field) {
            $run[$field] = CarbonImmutable::parse($run[$field], 'UTC')->toIso8601String();
        }
        if (! empty($run['display_at'])) {
            $run['display_at'] = CarbonImmutable::parse($run['display_at'], 'UTC')
                ->setTimezone('Asia/Tokyo')->toIso8601String();
        }
        $run['baseline'] = (string) $run['baseline'];
        $run['external_price'] = (string) $run['external_price'];
        return $run;
    }

    public function validateQuote(Metal $metal, array $quote, ?string $expectedSource = null,
        ?int $expectedVersion = null): array
    {
        $expectedSource ??= $this->source($metal);
        $valid = Validator::make($quote, [
            'source' => ['required', 'in:'.$expectedSource],
            'price' => ['required', 'numeric', 'gt:0', 'regex:/^\d{1,14}(?:\.\d{1,4})?$/'],
            'source_published_at' => ['required', 'date'], 'fetched_at' => ['required', 'date'],
            'source_setting_version' => ['nullable', 'integer', 'min:0'],
            'metal_code' => ['nullable', 'string', 'in:'.$metal->code],
        ])->validate();
        if ($expectedVersion !== null && (int) ($valid['source_setting_version'] ?? -1) !== $expectedVersion) {
            throw ValidationException::withMessages(['source_setting_version' => '価格取得元の設定版が一致しません。']);
        }
        $now = CarbonImmutable::now('Asia/Tokyo');
        $published = CarbonImmutable::parse($valid['source_published_at'], 'UTC')->setTimezone('Asia/Tokyo');
        $fetched = CarbonImmutable::parse($valid['fetched_at'], 'UTC')->setTimezone('Asia/Tokyo');
        if ($fetched->toDateString() !== $now->toDateString()
            || $published->greaterThan($fetched) || $fetched->greaterThan($now->addMinute())) {
            throw ValidationException::withMessages(['quote' => '本日正常取得した最新価格のみ公開できます。公表日時と取得日時を確認してください。']);
        }
        return ['source' => $valid['source'], 'price' => (string) $valid['price'],
            'source_published_at' => $published->utc()->format('Y-m-d H:i:s'),
            'fetched_at' => $fetched->utc()->format('Y-m-d H:i:s'),
            'source_setting_version' => isset($valid['source_setting_version'])
                ? (int) $valid['source_setting_version'] : null,
            'metal_code' => $valid['metal_code'] ?? $metal->code];
    }

    private function checkVersion(int $actual, int $expected): void
    {
        if ($actual !== $expected) {
            throw new HttpException(409, '別の画面で更新されています。再読み込みしてからやり直してください。');
        }
    }

    private function json(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function normalizeConfiguration(array $config): array
    {
        $config['baseline']['mode'] ??= 'auto';
        $config['baseline']['manual_price'] ??= null;
        $config['baseline']['coefficient'] = $this->normalizeNumericString($config['baseline']['coefficient'] ?? null);
        $config['baseline']['adjustment'] = $this->normalizeSignedIntegerString($config['baseline']['adjustment'] ?? null);
        foreach (self::CATEGORIES as $category) {
            if (! isset($config['categories'][$category]['items']) || ! is_array($config['categories'][$category]['items'])) {
                continue;
            }
            foreach ($config['categories'][$category]['items'] as &$item) {
                $item['value_mode'] ??= 'calculated';
                $item['manual_price'] ??= null;
                $item['coefficient'] = $this->normalizeNumericString($item['coefficient'] ?? null);
                $item['adjustment'] = $this->normalizeSignedIntegerString($item['adjustment'] ?? null);
            }
            unset($item);
        }
        return $config;
    }

    private function normalizeNumericString(mixed $value): mixed
    {
        return is_string($value) ? trim($value) : $value;
    }

    private function normalizeSignedIntegerString(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }
        $normalized = trim($value);
        return preg_match('/^\+\d{1,8}$/D', $normalized) === 1 ? substr($normalized, 1) : $normalized;
    }
}
