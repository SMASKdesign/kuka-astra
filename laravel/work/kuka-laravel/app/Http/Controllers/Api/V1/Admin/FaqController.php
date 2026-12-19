<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\FaqVersion;
use App\Services\FaqManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class FaqController extends Controller
{
    public function __construct(private readonly FaqManagementService $faqs) {}

    public function index(): JsonResponse
    {
        $rows = Faq::query()->with(['currentVersion', 'draftVersion', 'versions.creator', 'assignments'])
            ->orderBy('sort_order')->orderBy('id')->get();
        return response()->json(['data' => $rows->map(fn (Faq $faq) => $this->item($faq)), 'meta' => [
            'categories' => config('faqs.categories'), 'page_keys' => config('faqs.page_keys'),
        ]]);
    }

    public function store(Request $request): JsonResponse
    {
        $faq = $this->faqs->create($this->validated($request), $request->user());
        return response()->json(['data' => $this->fresh($faq), 'message' => 'FAQを下書きで作成しました。'], 201);
    }

    public function update(Request $request, Faq $faq): JsonResponse
    {
        $faq = $this->faqs->update($faq, $this->validated($request), $request->user());
        return response()->json(['data' => $this->fresh($faq), 'message' => '新しい下書き版を保存しました。']);
    }

    public function publish(Request $request, Faq $faq): JsonResponse
    {
        return response()->json(['data' => $this->fresh($this->faqs->publish($faq->load('assignments'), $request->user())), 'message' => 'FAQを公開しました。']);
    }

    public function archive(Request $request, Faq $faq): JsonResponse
    {
        return response()->json(['data' => $this->fresh($this->faqs->archive($faq, $request->user())), 'message' => 'FAQをアーカイブしました。']);
    }

    public function requestArchive(Request $request, Faq $faq): JsonResponse
    {
        $this->faqs->requestArchive($faq, $request->user());
        return response()->json(['message' => 'アーカイブ依頼を記録しました。']);
    }

    public function preview(Faq $faq): JsonResponse
    {
        $faq->load(['draftVersion', 'assignments']);
        return response()->json(['data' => ['question' => $faq->draftVersion?->question, 'answer' => $faq->draftVersion?->answer, 'category_label' => config("faqs.categories.{$faq->category_key}")]]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'question' => ['required', 'string', 'max:500'], 'answer' => ['required', 'string', 'max:5000'],
            'category_key' => ['required', Rule::in(array_keys(config('faqs.categories')))],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'items_assignment.enabled' => ['required', 'boolean'],
            'items_assignment.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'items_assignment.featured' => ['required', 'boolean'],
        ]);
    }

    /** @return array<string, mixed> */
    private function fresh(Faq $faq): array { return $this->item($faq->fresh(['currentVersion', 'draftVersion', 'versions.creator', 'assignments'])); }

    /** @return array<string, mixed> */
    private function item(Faq $faq): array
    {
        $assignment = $faq->assignments->firstWhere('page_key', 'items');
        return [
            'id' => $faq->getKey(), 'category_key' => $faq->category_key,
            'category_label' => config("faqs.categories.{$faq->category_key}", $faq->category_key),
            'status' => $faq->status, 'sort_order' => $faq->sort_order,
            'current_version_id' => $faq->current_version_id, 'draft_version_id' => $faq->draft_version_id,
            'current_version' => $faq->currentVersion ? $this->version($faq->currentVersion) : null,
            'draft_version' => $faq->draftVersion ? $this->version($faq->draftVersion) : null,
            'versions' => $faq->versions->map(fn (FaqVersion $version) => $this->version($version))->values(),
            'items_assignment' => $assignment ? [
                'enabled' => $assignment->enabled, 'sort_order' => $assignment->sort_order, 'featured' => $assignment->featured,
                'draft_enabled' => $assignment->draft_enabled, 'draft_sort_order' => $assignment->draft_sort_order, 'draft_featured' => $assignment->draft_featured,
            ] : null,
            'updated_at' => $faq->updated_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function version(FaqVersion $version): array
    {
        return ['id' => $version->getKey(), 'question' => $version->question, 'answer' => $version->answer, 'version_number' => $version->version_number, 'created_at' => $version->created_at?->toIso8601String(), 'created_by' => $version->creator?->name];
    }
}
