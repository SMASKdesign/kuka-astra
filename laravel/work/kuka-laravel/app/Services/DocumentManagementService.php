<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\MediaAsset;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class DocumentManagementService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param array<string, mixed> $data */
    public function create(array $data, UploadedFile $file, User $actor): Document
    {
        $path = $file->store('documents', 'local');

        try {
            return DB::transaction(function () use ($data, $file, $actor, $path): Document {
                $media = $this->createMedia($file, $path, $actor);
                $document = Document::query()->create([
                    'title' => $data['title'],
                    'description' => $data['description'] ?? null,
                    'category_key' => $data['category_key'],
                    'status' => Document::STATUS_DRAFT,
                    'sort_order' => $data['sort_order'] ?? 0,
                    'created_by' => $actor->getKey(),
                    'updated_by' => $actor->getKey(),
                ]);
                $version = $this->createVersion($document, $media, $data, $actor);
                $document->update(['current_version_id' => $version->getKey()]);

                $this->audit->record('document.created', $actor, $document, [], [
                    'title' => $document->title,
                    'category_key' => $document->category_key,
                    'status' => $document->status,
                ]);
                $this->recordVersionAudit($actor, $document, $version, null);

                return $document->refresh();
            });
        } catch (Throwable $exception) {
            if (is_string($path)) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    /** @param array<string, mixed> $data */
    public function update(Document $document, array $data, User $actor): Document
    {
        return DB::transaction(function () use ($document, $data, $actor): Document {
            $before = $document->only(['title', 'description', 'category_key', 'sort_order']);
            $document->update([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'category_key' => $data['category_key'],
                'sort_order' => $data['sort_order'],
                'updated_by' => $actor->getKey(),
            ]);

            if ($document->currentVersion !== null) {
                $document->currentVersion->update([
                    'version_label' => $data['version_label'] ?? null,
                    'revision_date' => $data['revision_date'] ?? null,
                ]);
            }

            $after = $document->fresh()->only(['title', 'description', 'category_key', 'sort_order']);
            $this->audit->record('document.metadata_updated', $actor, $document, $before, $after);
            if ($before['sort_order'] !== $after['sort_order']) {
                $this->audit->record('document.reordered', $actor, $document, ['sort_order' => $before['sort_order']], ['sort_order' => $after['sort_order']]);
            }

            return $document->refresh();
        });
    }

    /** @param array<string, mixed> $data */
    public function replace(Document $document, array $data, UploadedFile $file, User $actor): Document
    {
        $path = $file->store('documents', 'local');

        try {
            return DB::transaction(function () use ($document, $data, $file, $actor, $path): Document {
                $previousVersionId = $document->current_version_id;
                $media = $this->createMedia($file, $path, $actor);
                $version = $this->createVersion($document, $media, $data, $actor);
                $document->update([
                    'current_version_id' => $version->getKey(),
                    'updated_by' => $actor->getKey(),
                ]);
                $this->recordVersionAudit($actor, $document, $version, $previousVersionId);
                $this->audit->record('document.current_version_switched', $actor, $document,
                    ['current_version_id' => $previousVersionId],
                    ['current_version_id' => $version->getKey()],
                );

                return $document->refresh();
            });
        } catch (Throwable $exception) {
            if (is_string($path)) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    public function publish(Document $document, User $actor): Document
    {
        abort_unless($document->currentVersion?->mediaAsset?->mime_type === 'application/pdf', 422, '公開できるPDFが登録されていません。');

        return DB::transaction(function () use ($document, $actor): Document {
            $before = ['status' => $document->status, 'published_at' => $document->published_at?->toIso8601String()];
            $document->update([
                'status' => Document::STATUS_PUBLISHED,
                'published_at' => now(),
                'archived_at' => null,
                'updated_by' => $actor->getKey(),
            ]);
            $this->audit->record('document.published', $actor, $document, $before, [
                'status' => $document->status,
                'published_at' => $document->published_at?->toIso8601String(),
            ]);

            return $document->refresh();
        });
    }

    public function unpublish(Document $document, User $actor): Document
    {
        return $this->transition($document, $actor, Document::STATUS_DRAFT, 'document.unpublished', null);
    }

    public function archive(Document $document, User $actor): Document
    {
        return $this->transition($document, $actor, Document::STATUS_ARCHIVED, 'document.archived', now());
    }

    private function transition(Document $document, User $actor, string $status, string $action, mixed $archivedAt): Document
    {
        return DB::transaction(function () use ($document, $actor, $status, $action, $archivedAt): Document {
            $before = ['status' => $document->status];
            $document->update([
                'status' => $status,
                'archived_at' => $archivedAt,
                'updated_by' => $actor->getKey(),
            ]);
            $this->audit->record($action, $actor, $document, $before, ['status' => $status]);

            return $document->refresh();
        });
    }

    private function createMedia(UploadedFile $file, string|false $path, User $actor): MediaAsset
    {
        abort_if($path === false, 500, 'PDFを保存できませんでした。');

        return MediaAsset::query()->create([
            'disk' => 'local',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => 'application/pdf',
            'size' => $file->getSize(),
            'width' => null,
            'height' => null,
            'title' => '',
            'alt' => '',
            'created_by' => $actor->getKey(),
        ]);
    }

    /** @param array<string, mixed> $data */
    private function createVersion(Document $document, MediaAsset $media, array $data, User $actor): DocumentVersion
    {
        return DocumentVersion::query()->create([
            'document_id' => $document->getKey(),
            'media_asset_id' => $media->getKey(),
            'version_label' => $data['version_label'] ?? null,
            'revision_date' => $data['revision_date'] ?? null,
            'created_by' => $actor->getKey(),
        ]);
    }

    private function recordVersionAudit(User $actor, Document $document, DocumentVersion $version, ?int $previousVersionId): void
    {
        $this->audit->record('document.version_added', $actor, $document, [], [], [
            'version_id' => $version->getKey(),
            'previous_version_id' => $previousVersionId,
            'media_asset_id' => $version->media_asset_id,
            'version_label' => $version->version_label,
            'revision_date' => $version->revision_date?->toDateString(),
        ]);
    }
}
