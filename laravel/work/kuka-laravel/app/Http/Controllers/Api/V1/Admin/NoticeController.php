<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class NoticeController extends Controller
{
    /** 公開サイト（news.json）のカテゴリと合わせる */
    public const CATEGORIES = [
        'important' => '重要なお知らせ',
        'business' => '営業日・休業日',
        'market' => '価格関連のお知らせ',
        'documents' => '書類・手続き関連',
        'service' => 'システム・サービス',
        'other' => 'その他',
    ];

    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['draft', 'scheduled', 'published'])],
            'q' => ['nullable', 'string', 'max:100'],
            'deleted' => ['nullable', 'boolean'],
        ]);

        $deleted = $request->boolean('deleted');
        $query = $deleted ? Notice::onlyTrashed() : Notice::query();
        $page = $query
            ->with('author')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, fn ($query, $keyword) => $query->where('title', 'like', "%{$keyword}%"))
            ->orderByRaw('COALESCE(publish_at, created_at) DESC')
            ->paginate(20);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Notice $notice) => $this->item($notice))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'categories' => collect(self::CATEGORIES)->map(fn (string $label, string $code): array => [
                    'code' => $code,
                    'label' => $label,
                ])->values(),
                'counts' => [
                    'draft' => Notice::query()->where('status', 'draft')->count(),
                    'scheduled' => Notice::query()->where('status', 'scheduled')->count(),
                    'published' => Notice::query()->where('status', 'published')->count(),
                    'deleted' => Notice::onlyTrashed()->count(),
                ],
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $notice = Notice::query()->create($data + ['created_by' => $request->user()?->getKey()]);
        $this->audit->record('notice.created', $request->user(), $notice, [], $this->item($notice));

        return response()->json(['data' => $this->item($notice), 'message' => 'お知らせを作成しました。'], 201);
    }

    public function update(Request $request, Notice $notice): JsonResponse
    {
        $before = $this->item($notice);
        $notice->update($this->validated($request, $notice));
        $after = $this->item($notice->refresh());
        $this->audit->record('notice.updated', $request->user(), $notice, $before, $after);

        return response()->json(['data' => $after, 'message' => 'お知らせを更新しました。']);
    }

    /** 下書き・予約を今すぐ公開する */
    public function publish(Request $request, Notice $notice): JsonResponse
    {
        $before = $this->item($notice);
        $notice->update(['status' => 'published', 'publish_at' => now()]);
        $after = $this->item($notice->refresh());
        $this->audit->record('notice.published', $request->user(), $notice, $before, $after);

        return response()->json(['data' => $after, 'message' => '公開しました。']);
    }

    public function unpublish(Request $request, Notice $notice): JsonResponse
    {
        if ($notice->status !== 'published') {
            throw ValidationException::withMessages(['status' => '公開中のお知らせだけ公開を停止できます。']);
        }

        $before = $this->item($notice);
        $notice->update(['status' => 'draft']);
        $after = $this->item($notice->refresh());
        $this->audit->record('notice.unpublished', $request->user(), $notice, $before, $after);

        return response()->json(['data' => $after, 'message' => '公開を停止しました。']);
    }

    public function restore(Request $request, int $noticeId): JsonResponse
    {
        $restored = DB::transaction(function () use ($request, $noticeId): Notice {
            $notice = Notice::onlyTrashed()->lockForUpdate()->findOrFail($noticeId);
            $before = $this->item($notice);

            $notice->status = 'draft';
            $notice->restore();
            $notice->refresh();

            $this->audit->record('notice.restored', $request->user(), $notice, $before, $this->item($notice));

            return $notice;
        });

        return response()->json(['data' => $this->item($restored), 'message' => '下書きとして復元しました。']);
    }

    public function destroy(Request $request, Notice $notice): JsonResponse
    {
        $this->audit->record('notice.deleted', $request->user(), $notice, $this->item($notice), []);
        $notice->delete();

        return response()->json(['data' => null, 'message' => 'お知らせを削除しました。']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Notice $notice = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/', Rule::unique('notices', 'slug')->ignore($notice?->getKey())],
            'category_code' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string'],
            'is_important' => ['required', 'boolean'],
            'is_indexable' => ['required', 'boolean'],
            'status' => ['required', Rule::in(['draft', 'scheduled', 'published'])],
            'publish_at' => ['nullable', 'date', Rule::requiredIf(fn (): bool => $request->input('status') === 'scheduled')],
        ], [], [
            'title' => 'タイトル',
            'slug' => 'URLスラッグ',
            'category_code' => 'カテゴリ',
            'publish_at' => '公開日時',
        ]);

        // 本文は改行区切りで受け取り、段落の配列にして保存する（公開サイトが配列で読むため）
        $data['body'] = collect(preg_split('/\R{2,}|\R/u', (string) ($data['body'] ?? '')))
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->values()
            ->all();
        $data['excerpt'] = $data['excerpt'] ?? '';
        $data['slug'] = $data['slug'] ?: $this->generateSlug($data['title'], $notice);
        if ($data['status'] === 'published' && ($data['publish_at'] ?? null) === null) {
            $data['publish_at'] = now();
        }

        return $data;
    }

    /**
     * 日本語タイトルからは ASCII のスラッグが作れないので、その場合は日付ベースにする。
     * 同じ日に複数作られたときは連番を足す。
     */
    private function generateSlug(string $title, ?Notice $notice): string
    {
        $base = Str::slug(Str::limit($title, 60, '')) ?: 'news-'.now()->format('Y-m-d');
        $slug = $base;
        $suffix = 2;

        // SoftDeletes後もDBの一意制約がURLを予約する。新規時はID除外を付けない。
        while (Notice::withTrashed()->where('slug', $slug)
            ->when($notice !== null, fn ($query) => $query->whereKeyNot($notice->getKey()))
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * @return array<string, mixed>
     */
    private function item(Notice $notice): array
    {
        return [
            'id' => $notice->getKey(),
            'slug' => $notice->slug,
            'title' => $notice->title,
            'category_code' => $notice->category_code,
            'category_label' => self::CATEGORIES[$notice->category_code] ?? $notice->category_code,
            'excerpt' => $notice->excerpt,
            'body' => $notice->body ?? [],
            'is_important' => $notice->is_important,
            'is_indexable' => $notice->is_indexable,
            'status' => $notice->status,
            'is_visible' => $notice->isVisible(),
            'publish_at' => $notice->publish_at?->toIso8601String(),
            'author' => $notice->author?->name,
            'updated_at' => $notice->updated_at?->toIso8601String(),
            'deleted_at' => $notice->deleted_at?->toIso8601String(),
        ];
    }
}
