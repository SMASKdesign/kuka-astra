<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Support\PublicSite\Feeds\PriceFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 公開中の買取参考価格。
 *
 * 組み立ては PriceFeed に任せる。公開サイトの画面も同じものを使うので、
 * API と画面で違う値が出ることはない。
 */
class PublicPriceController extends Controller
{
    public function __construct(private PriceFeed $feed) {}

    public function __invoke(Request $request): JsonResponse
    {
        $feed = $this->feed->payload();

        $payload = [
            'meta' => [
                'updatedAt' => $feed['meta']['updatedAt'],
                'label' => '買取参考価格',
                'disclaimer' => '表示価格は相場・品位・重量・状態・お取引条件により変動します。',
            ],
            'metals' => $feed['metals'],
            'baseline_metals' => $feed['baseline_metals'],
            'price_categories' => $feed['price_categories'],
        ];

        // 中身が変わっていなければ 304 を返し、呼び出し側の再描画を避ける
        $etag = '"'.sha1((string) json_encode($payload)).'"';
        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304)->setEtag($etag);
        }

        return response()->json($payload)->setEtag($etag)->setPublic()->setMaxAge(60);
    }
}
