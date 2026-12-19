<?php

namespace App\Support\PublicSite\Feeds;

use App\Models\Faq;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class FaqFeed
{
    /** @return Collection<int, array<string, mixed>> */
    public function published(): Collection
    {
        return $this->safe(fn () => Faq::query()->published()->with('currentVersion')
            ->orderBy('sort_order')->orderBy('id')->get()->map(fn (Faq $faq) => $this->item($faq)));
    }

    /** @return Collection<int, array<string, mixed>> */
    public function assigned(string $pageKey, int $limit = 5): Collection
    {
        return $this->safe(fn () => Faq::query()->published()->with('currentVersion')
            ->whereHas('assignments', fn ($query) => $query->where('page_key', $pageKey)->where('enabled', true))
            ->with(['assignments' => fn ($query) => $query->where('page_key', $pageKey)])
            ->get()->sortBy(fn (Faq $faq) => [$faq->assignments->first()?->sort_order ?? PHP_INT_MAX, $faq->sort_order, $faq->id])
            ->take($limit)->values()->map(fn (Faq $faq) => $this->item($faq)));
    }

    /** @return Collection<int, array<string, mixed>> */
    private function safe(callable $callback): Collection
    {
        try {
            if (! Schema::hasTable('faqs') || ! Schema::hasTable('faq_versions')) return collect();
            return $callback();
        } catch (Throwable) {
            return collect();
        }
    }

    /** @return array<string, mixed> */
    private function item(Faq $faq): array
    {
        return [
            'id' => $faq->getKey(), 'question' => $faq->currentVersion?->question ?? '',
            'answer' => $faq->currentVersion?->answer ?? '', 'category_key' => $faq->category_key,
            'category_label' => config("faqs.categories.{$faq->category_key}", $faq->category_key),
        ];
    }
}
