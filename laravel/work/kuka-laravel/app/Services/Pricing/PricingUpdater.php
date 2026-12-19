<?php

namespace App\Services\Pricing;

use App\Models\Metal;
use App\Models\PriceFetchLog;
use App\Services\PriceCalculator;
use App\Services\Tanaka\TanakaPriceFetcher;
use App\Services\Tanaka\TanakaPriceParser;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class PricingUpdater
{
    public function __construct(private PricingService $pricing, private TanakaPriceFetcher $tanaka,
        private TanakaPriceParser $parser, private NetJapanPriceFetcher $netjapan,
        private NetJapanGeneralPriceFetcher $netjapanGeneral,
        private PricingSourceSettingService $sourceSetting, private PriceCalculator $calculator,
        private ApreMarketPriceFetcher $apre) {}

    public function fetchQuotes(): array
    {
        $metals = Metal::query()->where('is_active', true)->orderBy('sort_order')->get();
        $results = [];
        $frozen = $this->sourceSetting->freeze();
        $reads = $this->readQuotes($metals->pluck('code')->all(), $frozen['plan'], $frozen['version']);
        foreach ($metals as $metal) {
            $source = $this->pricing->source($metal, $frozen['plan']);
            try {
                if (($reads[$metal->code]['status'] ?? '') !== 'success') {
                    throw new \RuntimeException($reads[$metal->code]['message'] ?? '外部価格を確認できません。');
                }
                $quote = $this->pricing->recordQuote($metal, $reads[$metal->code]['quote'],
                    $source, $frozen['version']);
                $config = $this->pricing->configurationV2($metal);
                $saved = $config['approved'] ?? $config['draft'];
                $autoBaselines = $this->pricing->automaticBaselines($saved, (string) $quote['price']);
                DB::table('pricing_configurations')->where('metal_id', $metal->id)
                    ->update([
                        'auto_baseline' => $autoBaselines['business'],
                        'auto_baselines' => json_encode($autoBaselines, JSON_THROW_ON_ERROR),
                        'last_error' => null,
                        'updated_at' => now(),
                    ]);
                PriceFetchLog::query()->create(['metal_id' => $metal->id, 'source' => $source, 'status' => 'success',
                    'source_date' => CarbonImmutable::parse($quote['source_published_at'], 'UTC')->setTimezone('Asia/Tokyo')->toDateString(),
                    'purchase_price' => $quote['price'], 'message' => '外部価格を履歴へ保存（公開価格・下書きは未変更）']);
                $results[$metal->code] = ['status' => 'success', 'quote' => $quote];
            } catch (Throwable $error) {
                $message = $this->message($error);
                $this->pricing->recordFailure($metal, '外部価格の取得: '.$message);
                PriceFetchLog::query()->create(['metal_id' => $metal->id, 'source' => $source, 'status' => 'failed', 'message' => mb_substr($message, 0, 255)]);
                $results[$metal->code] = ['status' => 'failed', 'message' => $message];
            }
        }
        return $results;
    }

    /** One independent source read; no business-history writes for scheduler pre-checks. */
    public function readQuotes(array $codes, ?array $sourcePlan = null,
        ?int $sourceSettingVersion = null): array
    {
        if ($sourcePlan === null || $sourceSettingVersion === null) {
            $frozen = $this->sourceSetting->freeze();
            $sourcePlan ??= $frozen['plan'];
            $sourceSettingVersion ??= $frozen['version'];
        }
        $metals = Metal::query()->whereIn('code', $codes)->where('is_active', true)->get();
        $results = [];
        $sources = [];
        foreach ($metals as $metal) {
            $source = $this->pricing->source($metal, $sourcePlan);
            try {
                if (! array_key_exists($source, $sources)) {
                    try {
                        $sources[$source] = match ($source) {
                            PricingSourceSettingService::TANAKA => $this->parser->parse($this->tanaka->fetch()),
                            PricingSourceSettingService::NETJAPAN_GENERAL => $this->netjapanGeneral->fetch(),
                            PricingSourceSettingService::NETJAPAN => $this->netjapan->fetch(),
                            PricingSourceSettingService::APRE_MARKET => $this->apre->fetch(),
                            default => throw new \RuntimeException('未対応の価格取得元です。'),
                        };
                    } catch (Throwable $error) {
                        $sources[$source] = $error;
                    }
                }
                if ($sources[$source] instanceof Throwable) {
                    throw $sources[$source];
                }
                if ($source === PricingSourceSettingService::TANAKA) {
                    $result = $sources[$source];
                    if (! isset($result['metals'][$metal->code]['purchase'], $result['published_at'])) {
                        throw new \RuntimeException('田中の金属価格・公表時刻を確認できません。');
                    }
                    $quote = ['source' => 'tanaka', 'price' => $result['metals'][$metal->code]['purchase'],
                        'source_published_at' => $result['published_at']->toIso8601String(),
                        'fetched_at' => CarbonImmutable::now()->toIso8601String()];
                } elseif (in_array($source, [PricingSourceSettingService::NETJAPAN_GENERAL, PricingSourceSettingService::APRE_MARKET], true)) {
                    $result = $sources[$source];
                    if (! isset($result['prices'][$metal->code], $result['source_published_at'], $result['fetched_at'])) {
                        throw new \RuntimeException("選択した取得元の{$metal->code}買取価格を確認できません。");
                    }
                    $quote = ['source' => $source,
                        'price' => $result['prices'][$metal->code],
                        'source_published_at' => $result['source_published_at'],
                        'fetched_at' => $result['fetched_at']];
                } else {
                    if ($metal->code !== 'PALLADIUM') {
                        throw new \RuntimeException('パラジウム専用価格を他の金属へ流用できません。');
                    }
                    $quote = $sources[$source];
                }
                $quote['source_setting_version'] = $sourceSettingVersion;
                $quote['metal_code'] = $metal->code;
                $results[$metal->code] = ['status' => 'success', 'quote' => $this->pricing->validateQuote(
                    $metal, $quote, $source, $sourceSettingVersion
                )];
            } catch (Throwable $error) {
                $message = $this->message($error);
                $results[$metal->code] = ['status' => 'failed', 'message' => $message];
            }
        }
        return $results;
    }

    public function runDue(): array
    {
        return app(PricingSlotScheduler::class)->runDue();
    }

    private function message(Throwable $error): string
    {
        return mb_substr($error instanceof ValidationException ? implode(' ', array_merge(...array_values($error->errors())))
            : $error->getMessage(), 0, 2000);
    }
}
