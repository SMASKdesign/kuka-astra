<?php

namespace App\Support\PublicSite\Feeds;

use App\Models\DisplayPrice;
use App\Models\Metal;
use App\Models\PricePublication;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * 公開中の買取参考価格を組み立てる。
 *
 * 公開API（/api/v1/public/prices）と公開サイトの画面が同じここを使う。
 * どちらか一方だけ古い、という状態を作らないための単一の供給元。
 *
 * 公開スナップショット（pricing_runs、移行前は price_publications / display_prices）だけを読む。
 * 下書き（price_settings）は見ないので、管理画面で編集中の値は外に出ない。
 */
class PriceFeed
{
    /** 価格推移に使う直近の公開回数 */
    private const TREND_LENGTH = 10;

    /**
     * @return array<string, mixed> metals は一般買取互換、baseline_metals は共通基準価格。
     */
    public function payload(): array
    {
        // A metal's public visibility/order comes only from its published canonical fields.
        // Acquisition and snapshot processing remain independent of this public filter.
        $metals = Metal::query()->where('is_active', true)->where('is_public', true)
            ->orderBy('sort_order')->get();

        $general = [];
        $baselines = [];
        $categories = ['business' => [], 'general' => [], 'sales' => []];
        $runs = new PricingRunFeed;
        foreach ($metals as $metal) {
            $current = $runs->latest($metal);
            if ($current === null) {
                $legacy = $this->metal($metal);
                if ($legacy !== null) {
                    $legacy['price_basis'] = 'legacy_representative';
                    $general[] = $legacy;
                    $baselines[] = $legacy;
                    $categories['general'][] = $legacy;
                }
                continue;
            }
            $snapshotMetal = $runs->snapshotMetal($current, $metal->code);
            $business = $runs->tier($snapshotMetal, 'business');
            $previousBusiness = $runs->previousTier($metal, 'business', $current);
            $base = $this->identity($metal) + [
                'representative' => (int) $business['public_base'],
                'change' => $previousBusiness === null ? null
                    : (int) $business['public_base'] - (int) $previousBusiness['tier']['public_base'],
                'updatedAt' => \Illuminate\Support\Carbon::parse($current->display_at ?? $current->published_at, 'UTC')->toIso8601String(),
                'grades' => [],
                'trend' => array_column($runs->tierMornings($metal, 'business'), 'price'),
                'daily_trend' => $runs->tierMornings($metal, 'business'),
                'price_basis' => 'kuka_baseline',
            ];
            $baselines[] = $base;
            foreach (array_keys($categories) as $category) {
                $tier = $runs->tier($snapshotMetal, $category);
                if (! $tier['is_public']) {
                    continue;
                }
                $previousTier = $runs->previousTier($metal, $category, $current);
                $priorGrades = collect($previousTier['tier']['prices'] ?? [])->keyBy('key');
                $grades = collect($tier['prices'])->sortBy('sort_order')->map(function (array $grade) use ($priorGrades): array {
                    $prior = $priorGrades->get($grade['key']);
                    return [
                        // UUID keys remain available inside immutable runs, but are not part of the public contract.
                        // Existing snapshots may also contain that UUID in code, so normalize them at read time.
                        'code' => $this->publicGradeCode($grade),
                        'display_name' => $grade['display_name'],
                        'price' => (int) $grade['price'],
                        'previous_change' => $prior === null ? null : (int) $grade['price'] - (int) $prior['price'],
                        'note' => (string) ($grade['note'] ?? ''),
                        'sort_order' => (int) $grade['sort_order'],
                        'is_active' => true,
                        'custom_name' => true,
                        'is_representative' => (bool) ($grade['is_representative'] ?? false),
                    ];
                })->values()->all();
                $representative = collect($grades)->firstWhere('is_representative', true) ?? ($grades[0] ?? null);
                $categoryMetal = array_replace($base, [
                    'representative' => (int) $tier['public_base'],
                    'change' => $previousTier === null ? null
                        : (int) $tier['public_base'] - (int) $previousTier['tier']['public_base'],
                    'grades' => $grades,
                    'trend' => array_column($runs->tierMornings($metal, $category), 'price'),
                    'daily_trend' => $runs->tierMornings($metal, $category),
                    'price_basis' => $category,
                ]);
                $categories[$category][] = $categoryMetal;
                if ($category === 'general') {
                    $general[] = $categoryMetal;
                }
            }
        }

        return [
            'meta' => [
                'updatedAt' => collect($baselines)->pluck('updatedAt')->filter()->sort()->last(),
            ],
            'metals' => $general,
            'baseline_metals' => $baselines,
            'price_categories' => $categories,
        ];
    }

    /** @param array<string, mixed> $grade */
    private function publicGradeCode(array $grade): string
    {
        $stored = trim((string) ($grade['code'] ?? ''));

        return $stored !== '' && ! Str::isUuid($stored)
            ? $stored
            : trim((string) $grade['display_name']);
    }

    private function identity(Metal $metal): array
    {
        return [
            'id' => $metal->slug, 'code' => $metal->code, 'name' => $metal->name,
            'englishName' => $metal->english_name, 'symbol' => $metal->symbol,
            'unit' => $metal->unit, 'accent' => $metal->accent,
        ];
    }

    /**
     * @return array<string, mixed>|null 一度も公開していない金属は返さない
     */
    private function metal(Metal $metal): ?array
    {
        /** @var Collection<int, PricePublication> $history 新しい順 */
        $history = $metal->publications()->with('displayPrices')->take(self::TREND_LENGTH)->get();
        $latest = $history->first();
        if ($latest === null) {
            return null;
        }

        $previous = $this->legacyPreviousMorning($metal, $latest);
        $previousByCode = $previous?->displayPrices->keyBy('purity_code');

        $grades = $latest->displayPrices->sortBy('sort_order')->map(function (DisplayPrice $price) use ($previousByCode): array {
            $before = $previousByCode?->get($price->purity_code)?->display_price;

            return [
                'code' => $price->purity_code,
                'display_name' => $price->purity_name,
                'price' => (int) $price->display_price,
                'previous_change' => $before === null ? null : (int) $price->display_price - (int) $before,
                'note' => (string) $price->note,
                'sort_order' => (int) $price->sort_order,
                'is_active' => true,
            ];
        })->values();

        $representative = $latest->displayPrices->firstWhere('is_representative', true)
            ?? $latest->displayPrices->first();
        $representativeBefore = $representative === null
            ? null
            : $previousByCode?->get($representative->purity_code)?->display_price;

        return [
            'id' => $metal->slug,
            'code' => $metal->code,
            'name' => $metal->name,
            'englishName' => $metal->english_name,
            'symbol' => $metal->symbol,
            'unit' => $metal->unit,
            'accent' => $metal->accent,
            'representative' => $representative === null ? null : (int) $representative->display_price,
            // 初回公開だけの時点では前日比を出さない（0 と書くと「変動なし」に見えてしまう）
            'change' => $representative === null || $representativeBefore === null
                ? null
                : (int) $representative->display_price - (int) $representativeBefore,
            'updatedAt' => $latest->published_at?->toIso8601String(),
            'grades' => $grades->all(),
            'trend' => $this->trend($history),
        ];
    }

    /**
     * 代表品位の価格を古い順に並べたもの。公開が1回しかなければ推移は出さない。
     *
     * @param  Collection<int, PricePublication>  $history
     * @return array<int, int>
     */
    private function trend(Collection $history): array
    {
        if ($history->count() < 2) {
            return [];
        }

        return $history
            ->reverse()
            ->map(function (PricePublication $publication): ?int {
                $representative = $publication->displayPrices->firstWhere('is_representative', true)
                    ?? $publication->displayPrices->first();

                return $representative === null ? null : (int) $representative->display_price;
            })
            ->filter(fn (?int $value): bool => $value !== null)
            ->values()
            ->all();
    }

    private function legacyPreviousMorning(Metal $metal, PricePublication $latest): ?PricePublication
    {
        $dayStart = $latest->published_at->copy()->timezone('Asia/Tokyo')->startOfDay()->utc();
        $previous = null;
        $morningDate = null;
        $history = $metal->publications()->reorder()
            ->whereHas('publisher', fn ($query) => $query->where('username', 'price-bot'))
            ->where('published_at', '<', $dayStart)->where('reason', 'like', '相場の自動公開（%）')
            ->whereTime('published_at', '>=', '01:15:00')->whereTime('published_at', '<', '03:00:00')
            ->orderByDesc('published_at')->orderByDesc('id');
        foreach ($history->lazy(100) as $publication) {
            $at = $publication->published_at->copy()->timezone('Asia/Tokyo');
            $date = $at->toDateString();
            if ($at->isWeekend() || $publication->reason !== "相場の自動公開（{$date}）") {
                continue;
            }
            if ($morningDate !== null && $morningDate !== $date) {
                break;
            }
            $morningDate = $date;
            $previous = $publication;
        }
        return $previous?->load('displayPrices');
    }

    /**
     * @param  Collection<int, Metal>  $metals
     */
    private function latestPublishedAt(Collection $metals): ?string
    {
        return PricePublication::query()
            ->whereIn('metal_id', $metals->modelKeys())
            ->max('published_at');
    }
}
