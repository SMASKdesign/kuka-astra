<?php

namespace App\Services\Pricing;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** APRE's active business purchase table. Never use retail, branded bars or hidden shop tabs. */
final class ApreMarketPriceFetcher
{
    public const URL = 'https://purchase.apre-g.com/';
    private const MAX_AGE_HOURS = 96;

    public function fetch(): array
    {
        $response = Http::withUserAgent('KUKA-PriceBot/1.0 (+https://kukagold.co.jp/)')
            ->accept('text/html')->timeout(15)->get(self::URL);
        if (! $response->successful() || ! str_contains(strtolower($response->header('Content-Type') ?? ''), 'text/html')) {
            throw new RuntimeException('アプレの業者向け買取価格ページを取得できませんでした。');
        }
        return $this->parse($response->body());
    }

    public function parse(string $html, ?CarbonImmutable $now = null): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try { $loaded = $document->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET); }
        finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
        if (! $loaded) throw new RuntimeException('アプレの価格ページを解析できません。');
        $xpath = new DOMXPath($document);
        $cards = $xpath->query('//*[@data-id="souba"]');
        if ($cards->length !== 1) throw new RuntimeException('アプレの相場欄を一意に特定できません。');
        $card = $cards->item(0);
        $class = static fn(string $name): string => 'contains(concat(" ",normalize-space(@class)," ")," '.$name.' ")';
        $timestamps = $xpath->query('.//p['.$class('timeStamp').']', $card);
        if ($timestamps->length !== 1 || ! preg_match('/^\s*(\d{4}\/\d{1,2}\/\d{1,2})\s+(\d{2}:\d{2})\s+発表相場\s+税込価格\s*$/u', $timestamps->item(0)->textContent, $m)) {
            throw new RuntimeException('アプレの税込価格・公表日時を確認できません。');
        }
        $date = explode('/', $m[1]);
        $canonical = sprintf('%04d/%02d/%02d %s', (int)$date[0], (int)$date[1], (int)$date[2], $m[2]);
        $published = CarbonImmutable::createFromFormat('!Y/m/d H:i', $canonical, 'Asia/Tokyo');
        $fetched = ($now ?? CarbonImmutable::now('Asia/Tokyo'))->setTimezone('Asia/Tokyo');
        if (! $published || $published->format('Y/m/d H:i') !== $canonical
            || $published->greaterThan($fetched->addMinute()) || $published->lessThan($fetched->subHours(self::MAX_AGE_HOURS))) {
            throw new RuntimeException('アプレの公表日時が不正または古すぎます。');
        }
        $bodies = $xpath->query('.//div['.$class('TabBody').' and '.$class('isCurrent').']', $card);
        if ($bodies->length !== 1 || ! str_contains($card->textContent, '業者様専用')) {
            throw new RuntimeException('アプレの有効な業者向け相場表を確認できません。');
        }
        $body = $bodies->item(0);
        $prices = [];
        foreach (['GOLD'=>['買取価格','Gold'], 'SILVER'=>['銀スクラップ買取','Sv1000IG'],
            'PLATINUM'=>['買取価格','Platinum'], 'PALLADIUM'=>['金・プラチナコンビ買取','パラジウム']] as $metal=>[$heading,$label]) {
            $headers = $xpath->query('.//h3['.$class('priceTableHeader').' and normalize-space(.)="'.$heading.'"]', $body);
            if ($headers->length !== 1) throw new RuntimeException("アプレの{$metal}買取欄を特定できません。");
            $table = $headers->item(0)->nextSibling;
            while ($table && ! $table instanceof DOMElement) $table=$table->nextSibling;
            if (! $table || ! in_array('priceTableBody',explode(' ', $table->getAttribute('class')),true)) {
                throw new RuntimeException("アプレの{$metal}買取表が想定形式ではありません。");
            }
            $rows = $xpath->query('.//li[div['.$class('label').' and normalize-space(.)="'.$label.'"]]', $table);
            if ($rows->length !== 1) throw new RuntimeException("アプレの{$metal}価格を一意に特定できません。");
            $numbers=$xpath->query('./div['.$class('price').']/span['.$class('num').']',$rows->item(0));
            $units=$xpath->query('./div['.$class('price').']/small['.$class('unit').']',$rows->item(0));
            $number=$numbers->length===1 ? trim($numbers->item(0)->textContent) : '';
            if ($units->length !== 1 || trim($units->item(0)->textContent)!=='円/g'
                || ! preg_match('/^(?:\d{1,3}(?:,\d{3})+|\d{1,14})(?:\.\d{1,4})?$/D',$number)) {
                throw new RuntimeException("アプレの{$metal}価格または単位が不正です。");
            }
            $value=str_replace(',','',$number);
            if ((float)$value<=0 || strlen(explode('.',$value)[0])>14) throw new RuntimeException("アプレの{$metal}価格が範囲外です。");
            $prices[$metal]=$value;
        }
        return ['source'=>PricingSourceSettingService::APRE_MARKET,'prices'=>$prices,
            'source_published_at'=>$published->toIso8601String(),'fetched_at'=>$fetched->toIso8601String()];
    }
}
