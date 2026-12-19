<?php

namespace App\Services\Apre;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * 株式会社アプレの買取相場ページを取得する薄いHTTPラッパ。
 * 田中と同じく、識別できるUA・短いタイムアウト・少ないリトライで1日1回だけ叩く。
 */
class AprePriceFetcher
{
    public const URL = 'https://purchase.apre-g.com/';

    private const USER_AGENT = 'KUKA-PriceBot/1.0 (+https://kuka.example.jp/)';

    public function fetch(): string
    {
        try {
            $response = Http::withUserAgent(self::USER_AGENT)
                ->accept('text/html')
                ->timeout(15)
                ->retry(2, 2000, throw: false)
                ->get(self::URL);
        } catch (Throwable $e) {
            throw new ApreFetchException('アプレのページ取得に失敗しました：'.$e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new ApreFetchException('アプレのページ取得に失敗しました（HTTP '.$response->status().'）。');
        }

        return $response->body();
    }
}
