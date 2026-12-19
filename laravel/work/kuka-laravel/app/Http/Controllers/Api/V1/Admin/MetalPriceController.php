<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePricesRequest;
use App\Models\Metal;
use App\Models\PriceFetchLog;
use App\Models\User;
use App\Services\PriceManager;
use Illuminate\Http\JsonResponse;

class MetalPriceController extends Controller
{
    public function __construct(private PriceManager $manager) {}

    public function index(): JsonResponse
    {
        $metals = Metal::query()
            ->with(['purities.priceSetting', 'referencePrices', 'latestPublication.displayPrices'])
            ->orderBy('draft_sort_order')
            ->orderBy('sort_order')
            ->get();

        return response()->json(['data' => $metals->map(fn (Metal $metal) => $this->present($metal))->values()]);
    }

    public function draft(SavePricesRequest $request, Metal $metal): JsonResponse
    {
        return $this->store($request, $metal, publish: false);
    }

    public function publish(SavePricesRequest $request, Metal $metal): JsonResponse
    {
        return $this->store($request, $metal, publish: true);
    }

    private function store(SavePricesRequest $request, Metal $metal, bool $publish): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $saved = $this->manager->save($metal, $request->validated(), $user, $publish);
        $saved->load(['purities.priceSetting', 'referencePrices', 'latestPublication.displayPrices']);

        return response()->json(['data' => $this->present($saved)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Metal $metal): array
    {
        $published = $metal->latestPublication?->displayPrices->keyBy('purity_id');

        return [
            'id' => $metal->getKey(),
            'code' => $metal->code,
            'slug' => $metal->slug,
            'name' => $metal->name,
            'english_name' => $metal->english_name,
            'symbol' => $metal->symbol,
            'unit' => $metal->unit,
            'accent' => $metal->accent,
            'version' => (int) $metal->version,
            // 公開サイトに出すかどうか。取得は is_active 側で続くので、ここを切っても価格は更新される。
            'is_public' => (bool) ($metal->draft_is_public ?? $metal->is_public),
            'sort_order' => (int) ($metal->draft_sort_order ?? $metal->sort_order),
            'published_is_public' => (bool) $metal->is_public,
            'published_sort_order' => (int) $metal->sort_order,
            'price_source' => $metal->price_source,
            // 金属によって外部の情報源が違う（金・プラチナ・銀＝田中／パラジウム＝アプレ）
            'external_source' => $metal->externalSource(),
            'external_label' => $metal->externalSourceLabel(),
            'manual_price' => $metal->referencePrice('manual')?->price,
            'external_price' => $metal->externalSource() === null ? null : $metal->referencePrice($metal->externalSource())?->price,
            'external_fetched_at' => $metal->externalSource() === null
                ? null
                : $metal->referencePrice($metal->externalSource())?->updated_at?->toIso8601String(),
            'last_fetch' => $this->lastFetch($metal),
            'published_at' => $metal->latestPublication?->published_at?->toIso8601String(),
            'published_reason' => $metal->latestPublication?->reason,
            'has_unpublished_changes' => $this->hasUnpublishedChanges($metal),
            'purities' => $metal->purities->map(fn ($purity) => [
                'id' => $purity->getKey(),
                'code' => $purity->code,
                'display_name' => $purity->display_name,
                'note' => $purity->note,
                'is_published' => $purity->is_published,
                'is_representative' => $purity->is_representative,
                'sort_order' => $purity->sort_order,
                'coefficient' => $purity->priceSetting?->coefficient ?? '1.000000',
                'adjustment' => (string) ($purity->priceSetting?->adjustment ?? '0'),
                'calculated_price' => $purity->priceSetting?->calculated_price,
                'published_price' => $published?->get($purity->getKey())?->display_price,
            ])->values(),
        ];
    }

    /** @return array<string, mixed>|null */
    private function lastFetch(Metal $metal): ?array
    {
        $log = PriceFetchLog::query()->where('metal_id', $metal->getKey())->latest('id')->first();

        return $log === null ? null : [
            'status' => $log->status,
            'source_date' => $log->source_date?->toDateString(),
            'purchase_price' => $log->purchase_price,
            'purchase_diff' => $log->purchase_diff,
            'message' => $log->message,
            'at' => $log->created_at?->toIso8601String(),
        ];
    }

    /** 下書きが公開済みの内容と食い違っているか（画面に「未公開の変更あり」を出すため） */
    private function hasUnpublishedChanges(Metal $metal): bool
    {
        $published = $metal->latestPublication?->displayPrices->keyBy('purity_id');
        if ($published === null) {
            return true;
        }

        foreach ($metal->purities as $purity) {
            $snapshot = $published->get($purity->getKey());
            if ($purity->is_published !== ($snapshot !== null)) {
                return true;
            }
            if ($snapshot !== null && (int) $snapshot->display_price !== (int) $purity->priceSetting?->calculated_price) {
                return true;
            }
            if ($snapshot !== null && $snapshot->purity_name !== $purity->display_name) {
                return true;
            }
        }

        return false;
    }
}
