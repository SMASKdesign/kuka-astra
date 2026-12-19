<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Support\PublicSite\Feeds\SettingFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 公開サイトに載せる会社情報・連絡先。
 * 未入力の項目は返さない（公開サイト側で「準備中」の扱いをしやすくするため）。
 */
class PublicSettingController extends Controller
{
    public function __construct(private SettingFeed $feed) {}

    public function __invoke(Request $request): JsonResponse
    {
        $payload = [
            'data' => $this->feed->values(),
            'meta' => ['updatedAt' => $this->feed->updatedAt()],
        ];

        $etag = '"'.sha1((string) json_encode($payload)).'"';
        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304)->setEtag($etag);
        }

        return response()->json($payload)->setEtag($etag)->setPublic()->setMaxAge(300);
    }
}
