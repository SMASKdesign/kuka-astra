<?php

namespace App\Services;

use App\Models\Faq;
use App\Models\FaqPageAssignment;
use App\Models\FaqVersion;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

final class FaqManagementService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param array<string, mixed> $data */
    public function create(array $data, User $actor): Faq
    {
        return DB::transaction(function () use ($data, $actor): Faq {
            $faq = Faq::query()->create([
                'category_key' => $data['category_key'], 'status' => Faq::STATUS_DRAFT,
                'sort_order' => $data['sort_order'], 'created_by' => $actor->getKey(), 'updated_by' => $actor->getKey(),
            ]);
            $version = $this->version($faq, $data, $actor);
            $faq->update(['draft_version_id' => $version->getKey()]);
            $this->assignment($faq, $data['items_assignment']);
            $this->audit->record('faq.created', $actor, $faq, [], $this->state($faq->refresh()));
            $this->audit->record('faq.version_created', $actor, $faq, [], [], ['version_id' => $version->getKey(), 'version_number' => $version->version_number]);

            return $faq->refresh();
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Faq $faq, array $data, User $actor): Faq
    {
        return DB::transaction(function () use ($faq, $data, $actor): Faq {
            $before = $this->state($faq->load('assignments'));
            $version = $this->version($faq, $data, $actor);
            $faq->update([
                'category_key' => $data['category_key'], 'sort_order' => $data['sort_order'],
                'draft_version_id' => $version->getKey(), 'updated_by' => $actor->getKey(),
            ]);
            $this->assignment($faq, $data['items_assignment']);
            $after = $this->state($faq->refresh()->load('assignments'));
            $this->audit->record('faq.draft_updated', $actor, $faq, $before, $after);
            $this->audit->record('faq.version_created', $actor, $faq, [], [], ['version_id' => $version->getKey(), 'version_number' => $version->version_number]);
            if ($before['category_key'] !== $after['category_key']) $this->audit->record('faq.category_changed', $actor, $faq, ['category_key' => $before['category_key']], ['category_key' => $after['category_key']]);
            if ($before['sort_order'] !== $after['sort_order']) $this->audit->record('faq.reordered', $actor, $faq, ['sort_order' => $before['sort_order']], ['sort_order' => $after['sort_order']]);
            if ($before['items_assignment'] !== $after['items_assignment']) $this->audit->record('faq.assignment_changed', $actor, $faq, ['items' => $before['items_assignment']], ['items' => $after['items_assignment']]);

            return $faq->refresh();
        });
    }

    public function publish(Faq $faq, User $actor): Faq
    {
        abort_if($faq->draft_version_id === null, 422, '公開できる下書きがありません。');
        return DB::transaction(function () use ($faq, $actor): Faq {
            $before = $this->state($faq);
            $faq->assignments()->each(fn (FaqPageAssignment $assignment) => $assignment->update([
                'enabled' => $assignment->draft_enabled,
                'sort_order' => $assignment->draft_sort_order,
                'featured' => $assignment->draft_featured,
            ]));
            $action = $faq->status === Faq::STATUS_ARCHIVED ? 'faq.republished' : 'faq.published';
            $faq->update([
                'status' => Faq::STATUS_PUBLISHED, 'current_version_id' => $faq->draft_version_id,
                'published_at' => now(), 'archived_at' => null, 'updated_by' => $actor->getKey(),
            ]);
            $this->audit->record($action, $actor, $faq, $before, $this->state($faq->refresh()));

            return $faq->refresh();
        });
    }

    public function archive(Faq $faq, User $actor): Faq
    {
        return DB::transaction(function () use ($faq, $actor): Faq {
            $before = $this->state($faq);
            $faq->update(['status' => Faq::STATUS_ARCHIVED, 'archived_at' => now(), 'updated_by' => $actor->getKey()]);
            $this->audit->record('faq.archived', $actor, $faq, $before, $this->state($faq->refresh()));
            return $faq->refresh();
        });
    }

    public function requestArchive(Faq $faq, User $actor): void
    {
        $this->audit->record('faq.archive_requested', $actor, $faq, [], [], ['status' => $faq->status]);
    }

    /** @param array<string, mixed> $data */
    private function version(Faq $faq, array $data, User $actor): FaqVersion
    {
        $number = ((int) $faq->versions()->max('version_number')) + 1;
        return FaqVersion::query()->create([
            'faq_id' => $faq->getKey(), 'question' => $data['question'], 'answer' => $data['answer'],
            'version_number' => $number, 'created_by' => $actor->getKey(),
        ]);
    }

    /** @param array<string, mixed> $data */
    private function assignment(Faq $faq, array $data): void
    {
        $faq->assignments()->updateOrCreate(['page_key' => 'items'], [
            'draft_enabled' => $data['enabled'], 'draft_sort_order' => $data['sort_order'],
            'draft_featured' => $data['featured'],
        ]);
    }

    /** @return array<string, mixed> */
    private function state(Faq $faq): array
    {
        $assignment = $faq->relationLoaded('assignments') ? $faq->assignments->firstWhere('page_key', 'items') : $faq->assignments()->where('page_key', 'items')->first();
        return [
            'category_key' => $faq->category_key, 'status' => $faq->status, 'sort_order' => $faq->sort_order,
            'current_version_id' => $faq->current_version_id, 'draft_version_id' => $faq->draft_version_id,
            'items_assignment' => $assignment ? [
                'draft_enabled' => $assignment->draft_enabled,
                'draft_sort_order' => $assignment->draft_sort_order,
                'draft_featured' => $assignment->draft_featured,
            ] : null,
        ];
    }
}
