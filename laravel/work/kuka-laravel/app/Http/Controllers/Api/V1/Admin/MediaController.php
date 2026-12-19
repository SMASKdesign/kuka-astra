<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * 公開ページに載せる画像・PDF（古物商許可証、プライバシーポリシー等）の管理。
 * 実ファイルは public ディスクに保存する（要 `php artisan storage:link`）。
 */
class MediaController extends Controller
{
    private const MAX_KILOBYTES = 10240;

    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        $page = MediaAsset::query()
            ->whereDoesntHave('documentVersions')
            ->with('uploader')
            ->when($filters['q'] ?? null, fn ($query, $keyword) => $query->where(
                fn ($inner) => $inner->where('original_name', 'like', "%{$keyword}%")
                    ->orWhere('title', 'like', "%{$keyword}%")
            ))
            ->latest('id')
            ->paginate(24);

        return response()->json([
            'data' => $page->getCollection()->map(fn (MediaAsset $media) => $this->item($media))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'max_kilobytes' => self::MAX_KILOBYTES,
                // Windows のシンボリックリンクは is_link()/is_dir() が false を返すので file_exists() で見る
                'storage_linked' => file_exists(public_path('storage')),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.self::MAX_KILOBYTES],
        ], [], ['files' => 'ファイル']);

        $created = [];
        foreach ($request->file('files') as $file) {
            /** @var UploadedFile $file */
            $path = $file->store('documents', 'public');   // 衝突しない一意名で保存される
            [$width, $height] = $this->dimensions($file);

            $media = MediaAsset::query()->create([
                'disk' => 'public',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'size' => $file->getSize(),
                'width' => $width,
                'height' => $height,
                'created_by' => $request->user()?->getKey(),
            ]);

            $this->audit->record('media.uploaded', $request->user(), $media, [], [], [
                'original_name' => $media->original_name,
                'size' => $media->size,
            ]);
            $created[] = $this->item($media);
        }

        return response()->json(['data' => $created, 'message' => count($created).'件のファイルを追加しました。'], 201);
    }

    public function update(Request $request, MediaAsset $media): JsonResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'alt' => ['nullable', 'string', 'max:255'],
        ], [], ['title' => '表示名', 'alt' => '代替テキスト']);

        $media->update(['title' => $data['title'] ?? '', 'alt' => $data['alt'] ?? '']);

        return response()->json(['data' => $this->item($media->refresh()), 'message' => '情報を更新しました。']);
    }

    public function destroy(Request $request, MediaAsset $media): JsonResponse
    {
        if ($media->documentVersions()->exists()) {
            return response()->json([
                'message' => '公開書類の版履歴から参照されているため、このファイルは削除できません。',
            ], 409);
        }

        $disk = Storage::disk($media->disk);
        if ($disk->exists($media->path) && ! $disk->delete($media->path)) {
            return response()->json(['message' => '実ファイルを削除できなかったため、登録情報は維持しました。'], 500);
        }
        $this->audit->record('media.deleted', $request->user(), $media, [], [], [
            'original_name' => $media->original_name,
        ]);
        $media->delete();

        return response()->json(['data' => null, 'message' => 'ファイルを削除しました。']);
    }

    /** @return array{0: int|null, 1: int|null} */
    private function dimensions(UploadedFile $file): array
    {
        $info = @getimagesize($file->getRealPath());

        return $info === false ? [null, null] : [$info[0], $info[1]];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(MediaAsset $media): array
    {
        return [
            'id' => $media->getKey(),
            'url' => $media->url(),
            'original_name' => $media->original_name,
            'title' => $media->title,
            'alt' => $media->alt,
            'mime_type' => $media->mime_type,
            'is_image' => str_starts_with($media->mime_type, 'image/'),
            'size' => (int) $media->size,
            'width' => $media->width,
            'height' => $media->height,
            'uploader' => $media->uploader?->name,
            'created_at' => $media->created_at?->toIso8601String(),
        ];
    }
}
