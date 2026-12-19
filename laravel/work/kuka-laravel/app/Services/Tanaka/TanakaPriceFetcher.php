<?php

namespace App\Services\Tanaka;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * 田中貴金属の貴金属価格情報ページを取得する薄いHTTPラッパ。
 * 相手のサイトなので、識別できるUA・短いタイムアウト・少ないリトライで礼儀正しく叩く。
 * 呼び出しは1日1回（平日朝）のみ。
 */
class TanakaPriceFetcher
{
    public const URL = 'https://gold.tanaka.co.jp/commodity/souba/';

    private const USER_AGENT = 'KUKA-PriceBot/1.0 (+https://kukagold.co.jp/)';

    public function fetch(): string
    {
        try {
            $response = Http::withUserAgent(self::USER_AGENT)
                ->accept('text/html')
                ->timeout(10)
                ->retry(2, 2000, throw: false)
                ->get(self::URL);
        } catch (Throwable $e) {
            throw new TanakaFetchException('田中ページの取得に失敗しました：'.$e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            throw new TanakaFetchException('田中ページの取得に失敗しました（HTTP '.$response->status().'）。');
        }

        return $response->body();
    }
}
