<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Support\PublicSite\Feeds\NoticeFeed;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 公開中のお知らせ。組み立ては NoticeFeed に任せ、公開サイトの画面と同じものを返す。
 */
class PublicNoticeController extends Controller
{
    public function __construct(private NoticeFeed $feed) {}

    public function __invoke(Request $request): JsonResponse
    {
        $items = $this->feed->items((int) $request->integer('limit', 20))->values();

        $payload = [
            'meta' => [
                'updatedAt' => $this->feed->latestPublishedAt(),
                'total' => $items->count(),
            ],
            'categories' => collect($this->feed->categoryCodes())
                ->map(fn (string $label, string $code): array => ['code' => $code, 'label' => $label])
                ->values(),
            'items' => $items,
        ];

        $etag = '"'.sha1((string) json_encode($payload)).'"';
        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304)->setEtag($etag);
        }

        return response()->json($payload)->setEtag($etag)->setPublic()->setMaxAge(60);
    }
}
