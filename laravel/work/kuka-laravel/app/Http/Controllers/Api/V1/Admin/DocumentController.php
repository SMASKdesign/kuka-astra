<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\DocumentManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DocumentController extends Controller
{
    public function __construct(private readonly DocumentManagementService $documents) {}

    public function index(): JsonResponse
    {
        $rows = Document::query()
            ->with(['currentVersion.mediaAsset', 'versions.mediaAsset', 'versions.creator'])
            ->orderBy('sort_order')->orderBy('id')->get();

        return response()->json([
            'data' => $rows->map(fn (Document $document): array => $this->item($document)),
            'meta' => [
                'categories' => config('documents.categories'),
                'max_kilobytes' => config('documents.max_kilobytes'),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateDocument($request, true);
        /** @var UploadedFile $pdf */
        $pdf = $request->file('pdf');
        $document = $this->documents->create($data, $pdf, $request->user());

        return response()->json(['data' => $this->freshItem($document), 'message' => '下書きの公開書類を作成しました。'], 201);
    }

    public function update(Request $request, Document $document): JsonResponse
    {
        $data = $this->validateDocument($request, false);
        $document = $this->documents->update($document->load('currentVersion'), $data, $request->user());

        return response()->json(['data' => $this->freshItem($document), 'message' => '書類情報を更新しました。']);
    }

    public function addVersion(Request $request, Document $document): JsonResponse
    {
        $data = $request->validate([
            'pdf' => $this->pdfRules(),
            'version_label' => ['nullable', 'string', 'max:80'],
            'revision_date' => ['nullable', 'date_format:Y-m-d'],
        ], [], ['pdf' => 'PDF', 'version_label' => 'Version', 'revision_date' => '改定日']);
        /** @var UploadedFile $pdf */
        $pdf = $request->file('pdf');
        $document = $this->documents->replace($document, $data, $pdf, $request->user());

        return response()->json(['data' => $this->freshItem($document), 'message' => '新しいPDF版を登録しました。'], 201);
    }

    public function publish(Request $request, Document $document): JsonResponse
    {
        $document = $this->documents->publish($document->load('currentVersion.mediaAsset'), $request->user());

        return response()->json(['data' => $this->freshItem($document), 'message' => '書類を公開しました。']);
    }

    public function unpublish(Request $request, Document $document): JsonResponse
    {
        $document = $this->documents->unpublish($document, $request->user());

        return response()->json(['data' => $this->freshItem($document), 'message' => '書類を非公開にしました。']);
    }

    public function archive(Request $request, Document $document): JsonResponse
    {
        $document = $this->documents->archive($document, $request->user());

        return response()->json(['data' => $this->freshItem($document), 'message' => '書類をアーカイブしました。']);
    }

    public function versionFile(Document $document, DocumentVersion $version): StreamedResponse
    {
        abort_unless($version->document_id === $document->getKey(), 404);
        $media = $version->mediaAsset;
        abort_unless($media !== null && Storage::disk($media->disk)->exists($media->path), 404);

        return Storage::disk($media->disk)->response($media->path, $media->original_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ], 'inline');
    }

    /** @return array<string, mixed> */
    private function validateDocument(Request $request, bool $creating): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_key' => ['required', Rule::in(array_keys(config('documents.categories')))],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'version_label' => ['nullable', 'string', 'max:80'],
            'revision_date' => ['nullable', 'date_format:Y-m-d'],
            'pdf' => $creating ? $this->pdfRules() : ['prohibited'],
        ]);
    }

    /** @return array<int, string> */
    private function pdfRules(): array
    {
        return ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf,application/x-pdf', 'max:'.config('documents.max_kilobytes')];
    }

    /** @return array<string, mixed> */
    private function freshItem(Document $document): array
    {
        return $this->item($document->fresh(['currentVersion.mediaAsset', 'versions.mediaAsset', 'versions.creator']));
    }

    /** @return array<string, mixed> */
    private function item(Document $document): array
    {
        return [
            'id' => $document->getKey(),
            'title' => $document->title,
            'description' => $document->description,
            'category_key' => $document->category_key,
            'category_label' => config("documents.categories.{$document->category_key}", $document->category_key),
            'status' => $document->status,
            'sort_order' => $document->sort_order,
            'published_at' => $document->published_at?->toIso8601String(),
            'archived_at' => $document->archived_at?->toIso8601String(),
            'current_version_id' => $document->current_version_id,
            'current_version' => $document->currentVersion === null ? null : $this->versionItem($document, $document->currentVersion),
            'versions' => $document->versions->map(fn (DocumentVersion $version): array => $this->versionItem($document, $version))->values(),
        ];
    }

    /** @return array<string, mixed> */
    private function versionItem(Document $document, DocumentVersion $version): array
    {
        return [
            'id' => $version->getKey(),
            'version_label' => $version->version_label,
            'revision_date' => $version->revision_date?->toDateString(),
            'filename' => $version->mediaAsset?->original_name,
            'size' => (int) ($version->mediaAsset?->size ?? 0),
            'registered_at' => $version->created_at?->toIso8601String(),
            'registered_by' => $version->creator?->name,
            'is_current' => $document->current_version_id === $version->getKey(),
            'preview_url' => url("/api/v1/admin/documents/{$document->getKey()}/versions/{$version->getKey()}/file"),
        ];
    }
}
