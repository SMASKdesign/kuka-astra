<?php

namespace App\Services\Tanaka;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Carbon;

/**
 * 田中貴金属「貴金属価格情報」ページのHTMLから地金価格を取り出す。
 *
 * 依存しているマークアップ（2026-08-26 に実ページで確認済み）：
 *   価格表   <table id="metal_price">   ※ページ内で唯一 id を持つテーブル
 *   行       <tr class="gold|pt|silver">
 *   セル     td.purchase_tax（店頭買取・**採用する値**）/ td.retail_tax（店頭小売）
 *            td.purchase_ratio・td.retail_ratio（前日比）
 *   掲載日   <h3>地金価格<span>YYYY年MM月DD日 …</span></h3>
 *
 * ここが変わると TanakaFetchException を投げる。壊れた値を公開するより止まるほうが安全。
 * ※パラジウムはこのページに掲載が無い（金・プラチナ・銀のみ）。
 */
class TanakaPriceParser
{
    /** 田中サイトの行クラス → KUKAの金属コード */
    private const METAL_MAP = ['gold' => 'GOLD', 'pt' => 'PLATINUM', 'silver' => 'SILVER'];

    /**
     * @return array{date: Carbon, metals: array<string, array{purchase: string, retail: string, purchase_diff: string, retail_diff: string}>}
     */
    public function parse(string $html): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($document);

        return ['date' => $this->parseDate($xpath), 'published_at' => $this->parsePublishedAt($xpath), 'metals' => $this->parseMetals($xpath)];
    }

    private function parsePublishedAt(DOMXPath $xpath): ?Carbon
    {
        foreach ($xpath->query('//h3[contains(., "地金価格")]') as $heading) {
            if (preg_match('/(\d{4})年(\d{1,2})月(\d{1,2})日\s*(\d{1,2}):(\d{2})/u', $heading->textContent, $m) === 1) {
                return Carbon::createSafe((int) $m[1], (int) $m[2], (int) $m[3], (int) $m[4], (int) $m[5], 0, 'Asia/Tokyo');
            }
        }
        return null;
    }

    private function parseDate(DOMXPath $xpath): Carbon
    {
        foreach ($xpath->query('//h3[contains(., "地金価格")]/span') as $span) {
            if (preg_match('/(\d{4})年(\d{1,2})月(\d{1,2})日/u', $span->textContent, $matches) === 1) {
                return Carbon::create((int) $matches[1], (int) $matches[2], (int) $matches[3], 0, 0, 0, 'Asia/Tokyo');
            }
        }

        throw new TanakaFetchException('田中ページの価格日付を特定できませんでした（構造変化の可能性）。');
    }

    /** @return array<string, array{purchase: string, retail: string, purchase_diff: string, retail_diff: string}> */
    private function parseMetals(DOMXPath $xpath): array
    {
        $rows = $xpath->query('//table[@id="metal_price"]/tr[td]');
        if ($rows === false || $rows->length === 0) {
            throw new TanakaFetchException('田中ページの価格表（#metal_price）が見つかりませんでした（構造変化の可能性）。');
        }

        $metals = [];
        foreach ($rows as $row) {
            /** @var DOMElement $row */
            $code = $this->codeOf($row);
            if ($code === null) {
                continue;
            }

            $purchase = $this->cellNumber($xpath, $row, 'purchase_tax');
            // 採用する買取価格が正の数として読めない行は取り込まない（欠落＝その金属だけ失敗扱い）
            if ($purchase === null || preg_match('/^\d+(?:\.\d+)?$/', $purchase) !== 1 || (float) $purchase <= 0) {
                continue;
            }

            $metals[$code] = [
                'purchase' => $purchase,
                'retail' => $this->cellNumber($xpath, $row, 'retail_tax') ?? '',
                'purchase_diff' => $this->cellNumber($xpath, $row, 'purchase_ratio') ?? '',
                'retail_diff' => $this->cellNumber($xpath, $row, 'retail_ratio') ?? '',
            ];
        }

        return $metals;
    }

    private function codeOf(DOMElement $row): ?string
    {
        foreach (preg_split('/\s+/', (string) $row->getAttribute('class')) ?: [] as $token) {
            if (isset(self::METAL_MAP[$token])) {
                return self::METAL_MAP[$token];
            }
        }

        return null;
    }

    /** 指定クラスのセルから数値だけ取り出す（"25,770 円"→"25770" / "-398 円"→"-398"） */
    private function cellNumber(DOMXPath $xpath, DOMElement $row, string $class): ?string
    {
        $cells = $xpath->query('.//td[contains(concat(" ", normalize-space(@class), " "), " '.$class.' ")]', $row);
        if ($cells === false || $cells->length === 0) {
            return null;
        }

        $value = preg_replace('/[^0-9.\-]/', '', (string) $cells->item(0)?->textContent);

        return ($value === '' || $value === '-') ? null : $value;
    }
}
