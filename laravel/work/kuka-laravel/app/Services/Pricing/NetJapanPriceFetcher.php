<?php

namespace App\Services\Pricing;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class NetJapanPriceFetcher
{
    public const PAGE = 'https://www.net-japan.co.jp/precious_metal/print';
    public const PROXY = 'https://studio-api-proxy-rajzgb4wwq-an.a.run.app';

    public function fetch(): array
    {
        $page = Http::accept('text/html')->timeout(10)->retry(2, 1000, throw: false)->get(self::PAGE);
        if (! $page->successful()) {
            throw new RuntimeException('ネットジャパンの価格ページを取得できませんでした。');
        }
        $endpoint = $this->businessEndpoint($page->body());
        // This is the read-only request used by the official print page (verified 2026-09-17).
        $response = Http::acceptJson()->timeout(10)->retry(2, 1000, throw: false)
            ->post(self::PROXY.'?api_id='.rawurlencode($endpoint), ['api_id' => $endpoint, 'params' => (object) []]);
        if (! $response->successful()) {
            throw new RuntimeException('ネットジャパンの業者向け価格を取得できませんでした。');
        }
        return $this->parse($response->body());
    }

    public function businessEndpoint(string $html): string
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $node = (new DOMXPath($dom))->query('//script[@id="__NUXT_DATA__"]')->item(0);
        $data = $node ? json_decode($node->textContent, true, 512, JSON_THROW_ON_ERROR) : [];
        $matches = [];
        foreach ($data as $item) {
            if (! is_array($item) || ! isset($item['name'], $item['serverApiId'], $item['domain'], $item['method'])) {
                continue;
            }
            if (($data[$item['name']] ?? null) === '業者向け買取向けAPI'
                && ($data[$item['domain']] ?? null) === 'corporate-backend.vercel.app'
                && ($data[$item['method']] ?? null) === 'get') {
                $matches[] = $data[$item['serverApiId']] ?? '';
            }
        }
        if (count($matches) !== 1 || ! is_string($matches[0]) || ! preg_match('/^[a-zA-Z0-9]{10,64}$/', $matches[0])) {
            throw new RuntimeException('ネットジャパンの業者向け買取APIを識別できません。価格を更新せず確認が必要です。');
        }
        return $matches[0];
    }

    public function parse(string $json): array
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $rows = $data['contents'] ?? null;
        if (! is_array($rows) || count($rows) !== 1) {
            throw new RuntimeException('ネットジャパンの価格データが想定形式ではありません。');
        }
        $date = $rows[0]['marketDate'] ?? '';
        $price = $rows[0]['highlight']['pd']['price'] ?? '';
        if (! is_string($date) || ! preg_match('/^\d{4}\/\d{2}\/\d{2} \d{2}:\d{2}$/', $date)
            || ! is_string($price) || ! preg_match('/^(?:\d{1,3}(?:,\d{3})+|\d+)(?:\.\d{1,4})?$/', $price)) {
            throw new RuntimeException('ネットジャパンのパラジウム価格・公表日時を特定できません。');
        }
        $published = CarbonImmutable::createFromFormat('!Y/m/d H:i', $date, 'Asia/Tokyo');
        if (! $published || $published->format('Y/m/d H:i') !== $date || (float) str_replace(',', '', $price) <= 0) {
            throw new RuntimeException('ネットジャパンのパラジウム価格・日時が不正です。');
        }
        return ['source' => 'netjapan', 'price' => str_replace(',', '', $price),
            'source_published_at' => $published->toIso8601String(), 'fetched_at' => CarbonImmutable::now()->toIso8601String()];
    }
}
