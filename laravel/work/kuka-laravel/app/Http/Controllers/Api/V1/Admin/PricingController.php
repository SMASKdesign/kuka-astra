<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Metal;
use App\Models\PriceFetchLog;
use App\Services\Pricing\PricingService;
use App\Services\Pricing\PricingSourceSettingService;
use App\Services\Pricing\PublicSnapshotService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PricingController extends Controller
{
    public function __construct(private PricingService $pricing,
        private PricingSourceSettingService $sourceSetting) {}

    public function index(?Request $request = null): JsonResponse
    {
        $snapshot = DB::table('pricing_public_snapshots')->orderByDesc('published_at')->orderByDesc('id')->first();
        $publicMetals = $snapshot ? json_decode($snapshot->metals, true, 512, JSON_THROW_ON_ERROR) : [];
        return response()->json([
            'metals' => Metal::query()->orderBy('sort_order')->get()->map(function (Metal $metal) use ($snapshot, $publicMetals): array {
                $item = $this->present($metal);
                $item['current_public'] = $snapshot && isset($publicMetals[$metal->code]) ? [
                    'base' => (string) $publicMetals[$metal->code]['public_base'],
                    'tiers' => $publicMetals[$metal->code]['tiers'] ?? null,
                    'display_at' => CarbonImmutable::parse($snapshot->display_at, 'UTC')->setTimezone('Asia/Tokyo')->toIso8601String(),
                    'mode' => $snapshot->mode,
                ] : null;
                return $item;
            })->values(),
            'schedule' => $this->pricing->schedule(),
            'source_setting' => $this->sourceSetting->canManage(($request ?? request())->user())
                ? $this->sourceSetting->current() : null,
        ]);
    }

    public function sourceSetting(Request $request): JsonResponse
    {
        // Source selection is role-scoped; it does not grant system permissions.
        abort_unless($this->sourceSetting->canManage($request->user()), 403);

        $valid = $request->validate([
            'precious_group_source' => ['required', 'in:tanaka,netjapan,apre'],
            'version' => ['required', 'integer', 'min:0'],
        ]);

        return response()->json($this->sourceSetting->switch(
            $valid['precious_group_source'], (int) $valid['version'], $request->user()
        ));
    }

    public function fetch(\App\Services\Pricing\PricingUpdater $updater): JsonResponse
    {
        return response()->json(['results' => $updater->fetchQuotes()]);
    }

    public function draft(Request $request, Metal $metal): JsonResponse
    {
        $payload = $this->payload($request);
        $this->pricing->saveDraft($metal, $payload['configuration'], (int) $payload['version'], $request->user(), trim($payload['reason'] ?? '') ?: '価格設定を保存');
        return response()->json($this->present($metal));
    }

    public function publish(Request $request, Metal $metal): JsonResponse
    {
        return response()->json(['message' => '金属別公開は終了しました。4金属一括公開を使用してください。'], 409);
    }

    public function publishSnapshot(Request $request, PublicSnapshotService $snapshots): JsonResponse
    {
        $valid = $request->validate(['time' => ['required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['required', 'uuid']]);
        $display = CarbonImmutable::parse(CarbonImmutable::now('Asia/Tokyo')->toDateString().' '.$valid['time'], 'Asia/Tokyo');
        $quotes = [];
        foreach (PublicSnapshotService::CODES as $code) {
            $metal = Metal::query()->where('code', $code)->firstOrFail();
            $quotes[$code] = $this->pricing->latestQuote($metal);
        }
        $snapshot = $snapshots->publish($quotes, 'manual', $display, 'manual:'.$valid['idempotency_key'],
            $request->user(), trim($valid['reason'] ?? '') ?: '手動公開');
        return response()->json(['data' => $snapshot]);
    }

    public function republish(Request $request, PublicSnapshotService $snapshots, int $snapshot): JsonResponse
    {
        $valid = $request->validate(['time' => ['required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['required', 'uuid']]);
        $display = CarbonImmutable::parse(CarbonImmutable::now('Asia/Tokyo')->toDateString().' '.$valid['time'], 'Asia/Tokyo');
        $result = $snapshots->publish([], 'republish', $display, 'republish:'.$valid['idempotency_key'],
            $request->user(), trim($valid['reason'] ?? '') ?: '再公開', $snapshot);
        return response()->json(['data' => $result]);
    }

    public function schedule(Request $request): JsonResponse
    {
        return response()->json($this->pricing->saveSchedule($request->all(), $request->user()));
    }

    public function history(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'metal' => ['nullable', 'string', 'exists:metals,code'],
            'category' => ['nullable', 'in:business,general,sales'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => array_merge(['nullable', 'date_format:Y-m-d'], $request->filled('from') ? ['after_or_equal:from'] : []),
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = DB::table('pricing_public_snapshots')->orderByDesc('published_at')->orderByDesc('id');
        if (! empty($filters['from'])) {
            $query->where('display_at', '>=', CarbonImmutable::parse($filters['from'], 'Asia/Tokyo')->startOfDay()->utc()->format('Y-m-d H:i:s'));
        }
        if (! empty($filters['to'])) {
            $query->where('display_at', '<', CarbonImmutable::parse($filters['to'], 'Asia/Tokyo')->addDay()->startOfDay()->utc()->format('Y-m-d H:i:s'));
        }
        $page = $query->paginate(25);
        return response()->json([
            'data' => array_map(fn ($row) => [
                'id' => $row->id, 'mode' => $row->mode,
                'display_at' => CarbonImmutable::parse($row->display_at, 'UTC')->setTimezone('Asia/Tokyo')->toIso8601String(),
                'published_at' => CarbonImmutable::parse($row->published_at, 'UTC')->toIso8601String(),
                'reason' => $row->reason, 'republished_from' => $row->republished_from,
                'metals' => json_decode($row->metals, true, 512, JSON_THROW_ON_ERROR),
            ], $page->items()),
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]);
    }

    private function payload(Request $request): array
    {
        return $request->validate([
            'version' => ['required', 'integer', 'min:1'], 'reason' => ['nullable', 'string', 'max:500'],
            'configuration' => ['required', 'array'],
        ]);
    }

    private function present(Metal $metal): array
    {
        $config = $this->pricing->configurationV2($metal);
        $latest = DB::table('pricing_runs')->where('metal_id', $metal->id)->orderByDesc('published_at')->orderByDesc('id')->first();
        $quote = $this->pricing->latestQuote($metal);
        $lastFetch = PriceFetchLog::query()->where('metal_id', $metal->id)
            ->where('source', $this->pricing->source($metal))->latest('id')->first();
        return [
            'code' => $metal->code, 'name' => $metal->name, 'version' => $config['version'],
            'draft' => $config['draft'], 'approved' => $config['approved'],
            'auto_baseline' => $config['auto_baseline'] ?? null,
            'auto_baselines' => $config['auto_baselines']
                ? json_decode($config['auto_baselines'], true, 512, JSON_THROW_ON_ERROR) : null,
            'source' => $this->pricing->source($metal), 'external_price' => $quote ? (string) $quote['price'] : null,
            'external_published_at' => $quote ? \Carbon\CarbonImmutable::parse($quote['source_published_at'], 'UTC')->toIso8601String() : null,
            'external_fetched_at' => $quote ? \Carbon\CarbonImmutable::parse($quote['fetched_at'], 'UTC')->toIso8601String() : null,
            'external_fetch_status' => $lastFetch?->status ?? 'not_recorded',
            'latest_run' => $latest ? $this->pricing->presentRun($latest) : null,
        ];
    }
}
