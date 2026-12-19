<?php

namespace App\Services\Pricing;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class NetJapanGeneralPriceFetcher
{
    public const API_ID = 'c1676ff29159431fa9c6';
    public const PROXY = 'https://studio-api-proxy-rajzgb4wwq-an.a.run.app';
    private const MAX_AGE_HOURS = 96;

    public function fetch(): array
    {
        $response = Http::acceptJson()->timeout(10)->retry(2, 1000, throw: false)
            ->post(self::PROXY.'/?api_id='.self::API_ID, [
                'api_id' => self::API_ID,
                'params' => (object) [],
            ]);
        if (! $response->successful()) {
            throw new RuntimeException('ネットジャパンの一般買取価格を取得できませんでした。');
        }

        return $this->parse($response->body());
    }

    /** @return array{source:string,prices:array<string,string>,source_published_at:string,fetched_at:string} */
    public function parse(string $json, ?CarbonImmutable $now = null): array
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            throw new RuntimeException('ネットジャパンの一般買取価格データがJSONではありません。', 0, $error);
        }
        if (! is_array($data) || array_keys($data) !== ['contents']) {
            throw new RuntimeException('ネットジャパンの一般買取価格データが想定形式ではありません。');
        }
        $rows = $data['contents'];
        if (! is_array($rows) || count($rows) !== 1 || ! is_array($rows[0])) {
            throw new RuntimeException('ネットジャパンの一般買取価格データが想定形式ではありません。');
        }
        $date = $rows[0]['marketDate'] ?? null;
        $highlight = $rows[0]['highlight'] ?? null;
        if (! is_string($date) || ! is_array($highlight)
            || ! preg_match('/^\d{4}\/\d{2}\/\d{2} \d{2}:\d{2}$/D', $date)) {
            throw new RuntimeException('ネットジャパンの一般買取価格・公表日時を特定できません。');
        }

        $prices = [];
        foreach (['GOLD' => 'gold', 'SILVER' => 'silver', 'PLATINUM' => 'pt'] as $metal => $key) {
            $node = $highlight[$key] ?? null;
            if (! is_array($node) || array_key_exists('sale', $node) || array_key_exists('salePrice', $node)) {
                throw new RuntimeException("ネットジャパンの{$metal}一般買取価格を特定できません。");
            }
            $price = $node['price'] ?? null;
            if (! is_string($price) || ! preg_match('/^(?:\d{1,3}(?:,\d{3})+|\d+)$/D', $price)) {
                throw new RuntimeException("ネットジャパンの{$metal}一般買取価格が不正です。");
            }
            $normalized = str_replace(',', '', $price);
            if ((int) $normalized <= 0) {
                throw new RuntimeException("ネットジャパンの{$metal}一般買取価格が不正です。");
            }
            $prices[$metal] = $normalized;
        }

        $published = CarbonImmutable::createFromFormat('!Y/m/d H:i', $date, 'Asia/Tokyo');
        $fetched = ($now ?? CarbonImmutable::now('Asia/Tokyo'))->setTimezone('Asia/Tokyo');
        if (! $published || $published->format('Y/m/d H:i') !== $date
            || $published->greaterThan($fetched->addMinute())
            || $published->lessThan($fetched->subHours(self::MAX_AGE_HOURS))) {
            throw new RuntimeException('ネットジャパンの一般買取価格の公表日時が不正または古すぎます。');
        }

        return [
            'source' => PricingSourceSettingService::NETJAPAN_GENERAL,
            'prices' => $prices,
            'source_published_at' => $published->toIso8601String(),
            'fetched_at' => $fetched->toIso8601String(),
        ];
    }
}
