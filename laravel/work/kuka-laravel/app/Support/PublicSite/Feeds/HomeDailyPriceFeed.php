<?php

namespace App\Support\PublicSite\Feeds;

use App\Models\Metal;
use App\Models\PricePublication;

/** Typed morning baselines, with unmixed legacy history until each metal's first new run. */
final class HomeDailyPriceFeed
{
    /** @return array<string, list<array{date: string, price: int}>> */
    public function payload(): array
    {
        $result = [];
        $runs = new PricingRunFeed;
        // Home is the business baseline SSOT and intentionally ignores public
        // tier visibility. A hidden business price still keeps Home continuity.
        foreach (Metal::query()->where('is_active', true)->get() as $metal) {
            if ($runs->latest($metal) !== null) {
                $result[$metal->slug] = $runs->tierMornings($metal, 'business');
                continue;
            }
            $days = [];
            // published_at is stored in UTC: Tokyo 10:15–12:00 is UTC 01:15–03:00.
            $history = $metal->publications()->reorder()
                ->whereHas('publisher', fn ($query) => $query->where('username', 'price-bot'))
                ->where('reason', 'like', '相場の自動公開（%）')
                ->whereTime('published_at', '>=', '01:15:00')
                ->whereTime('published_at', '<', '03:00:00')
                ->whereNotNull('published_at')->orderByDesc('published_at')->orderByDesc('id');
            foreach ($history->lazy(100) as $publication) {
                $publishedAt = $publication->published_at->copy()->setTimezone('Asia/Tokyo');
                $date = $publishedAt->format('Y-m-d');
                if ($publishedAt->isWeekend() || $publication->reason !== "相場の自動公開（{$date}）") {
                    continue;
                }
                // Finish reading the seventh day as well. Descending traversal leaves
                // the earliest timestamp (then smallest ID) as that day's snapshot.
                if (!isset($days[$date]) && count($days) === 7) {
                    break;
                }
                $days[$date] = $publication;
            }

            // Only the selected daily snapshots need their display prices loaded.
            $selected = new \Illuminate\Database\Eloquent\Collection(array_values($days));
            $selected->load('displayPrices');
            $result[$metal->slug] = [];
            foreach (array_reverse($days, true) as $date => $publication) {
                /** @var PricePublication $publication */
                $price = $publication->displayPrices->firstWhere('is_representative', true)
                    ?? $publication->displayPrices->first();
                if ($price !== null) {
                    $result[$metal->slug][] = ['date' => $date, 'price' => (int) $price->display_price];
                }
            }
        }

        return $result;
    }
}
