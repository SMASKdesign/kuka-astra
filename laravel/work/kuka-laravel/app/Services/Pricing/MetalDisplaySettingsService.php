<?php

namespace App\Services\Pricing;

use App\Models\Metal;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class MetalDisplaySettingsService
{
    public function __construct(private AuditLogger $audit) {}

    /** @return Collection<int, Metal> */
    public function drafts(): Collection
    {
        return Metal::query()->orderBy('draft_sort_order')->orderBy('sort_order')->get();
    }

    public function hasUnpublishedChanges(): bool
    {
        return Metal::query()->get()->contains(fn (Metal $metal): bool =>
            (bool) ($metal->draft_is_public ?? $metal->is_public) !== (bool) $metal->is_public
            || (int) ($metal->draft_sort_order ?? $metal->sort_order) !== (int) $metal->sort_order
        );
    }

    /**
     * @param array<int, array{code: string, is_public: bool}> $items
     * @return Collection<int, Metal>
     */
    public function saveDraft(array $items, ?User $actor): Collection
    {
        return DB::transaction(function () use ($items, $actor): Collection {
            $metals = Metal::query()->lockForUpdate()->get()->keyBy('code');
            $before = $metals->map(fn (Metal $metal): array => $this->draftSnapshot($metal))->all();

            foreach (array_values($items) as $index => $item) {
                $metal = $metals->get($item['code']);
                if (! $metal instanceof Metal) {
                    continue;
                }
                $metal->update([
                    'draft_is_public' => (bool) $item['is_public'],
                    'draft_sort_order' => ($index + 1) * 10,
                ]);
            }

            $fresh = $this->drafts();
            $after = $fresh->keyBy('code')->map(fn (Metal $metal): array => $this->draftSnapshot($metal))->all();
            $this->audit->record('prices.visibility_draft_saved', $actor, null, $before, $after);

            return $fresh;
        }, 3);
    }

    /** Must be called inside the caller's publication transaction. */
    public function publishDraftsWithinTransaction(?User $actor): Collection
    {
        $metals = Metal::query()->orderBy('id')->lockForUpdate()->get();
        $hasChanges = $metals->contains(fn (Metal $metal): bool =>
            (bool) ($metal->draft_is_public ?? $metal->is_public) !== (bool) $metal->is_public
            || (int) ($metal->draft_sort_order ?? $metal->sort_order) !== (int) $metal->sort_order
        );
        if (! $hasChanges) {
            return Metal::query()->orderBy('sort_order')->get();
        }

        $before = $metals->keyBy('code')->map(fn (Metal $metal): array => $this->publishedSnapshot($metal))->all();

        foreach ($metals as $metal) {
            $metal->update([
                'is_public' => (bool) ($metal->draft_is_public ?? $metal->is_public),
                'sort_order' => (int) ($metal->draft_sort_order ?? $metal->sort_order),
            ]);
        }

        $fresh = Metal::query()->orderBy('sort_order')->get();
        $after = $fresh->keyBy('code')->map(fn (Metal $metal): array => $this->publishedSnapshot($metal))->all();
        $this->audit->record('prices.visibility_published', $actor, null, $before, $after);

        return $fresh;
    }

    /** @return Collection<int, Metal> */
    public function publish(?User $actor): Collection
    {
        return DB::transaction(fn (): Collection => $this->publishDraftsWithinTransaction($actor), 3);
    }

    /** @return array<string, bool|int> */
    private function draftSnapshot(Metal $metal): array
    {
        return [
            'is_public' => (bool) ($metal->draft_is_public ?? $metal->is_public),
            'sort_order' => (int) ($metal->draft_sort_order ?? $metal->sort_order),
        ];
    }

    /** @return array<string, bool|int> */
    private function publishedSnapshot(Metal $metal): array
    {
        return [
            'is_public' => (bool) $metal->is_public,
            'sort_order' => (int) $metal->sort_order,
        ];
    }
}
