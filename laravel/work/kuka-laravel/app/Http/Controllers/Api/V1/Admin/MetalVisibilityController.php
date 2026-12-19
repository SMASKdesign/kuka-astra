<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Metal;
use App\Services\Pricing\MetalDisplaySettingsService;
use App\Services\Pricing\PublicSnapshotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * 公開サイトに出す金属と、その並び順を切り替える。
 *
 * ここで触るのは表示だけ。価格の取得（prices:fetch-tanaka / prices:fetch-apre）と
 * 自動公開は is_active を見ているので、非表示にしても裏では取得が続く。
 * 再表示したときにすぐ最新価格が出るようにするため（代表判断・2026-09-04）。
 */
class MetalVisibilityController extends Controller
{
    public function __construct(private MetalDisplaySettingsService $display) {}

    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'metals' => ['required', 'array', 'size:4'],
            'metals.*.code' => [
                'required',
                'distinct',
                Rule::in(PublicSnapshotService::CODES),
                Rule::exists('metals', 'code'),
            ],
            'metals.*.is_public' => ['required', 'boolean'],
        ], [], [
            'metals' => '金属',
        ]);

        $fresh = $this->display->saveDraft($data['metals'], $request->user());

        return response()->json([
            'data' => $fresh->map(fn (Metal $metal): array => [
                'code' => $metal->code,
                'name' => $metal->name,
                'is_public' => (bool) ($metal->draft_is_public ?? $metal->is_public),
                'sort_order' => (int) ($metal->draft_sort_order ?? $metal->sort_order),
                'published_is_public' => (bool) $metal->is_public,
                'published_sort_order' => (int) $metal->sort_order,
            ])->values(),
            'message' => '公開する金属と並び順を下書きへ保存しました。',
        ]);
    }

    public function publish(Request $request): JsonResponse
    {
        $fresh = $this->display->publish($request->user());

        return response()->json([
            'data' => $fresh->map(fn (Metal $metal): array => [
                'code' => $metal->code,
                'name' => $metal->name,
                'is_public' => (bool) ($metal->draft_is_public ?? $metal->is_public),
                'sort_order' => (int) ($metal->draft_sort_order ?? $metal->sort_order),
                'published_is_public' => (bool) $metal->is_public,
                'published_sort_order' => (int) $metal->sort_order,
            ])->values(),
            'message' => '金属の表示設定を公開しました。価格と表示日時は変更していません。',
        ]);
    }
}
