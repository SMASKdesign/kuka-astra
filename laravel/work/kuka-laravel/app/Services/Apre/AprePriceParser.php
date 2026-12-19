<?php

namespace App\Services\Apre;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Carbon;

/**
 * 株式会社アプレの買取相場ページからパラジウム価格を取り出す。
 * 田中の相場ページにパラジウムの掲載が無いため、こちらを情報源にしている。
 *
 * 依存しているマークアップ（2026-08-31 に実ページで確認済み）：
 *   発表日時  <p class="timeStamp">2026/8/31 11:30 発表相場 税込価格</p>
 *   価格      <li><div class="label">パラジウム</div>
 *                <div class="price"><span class="num">7,602</span><small class="unit">円/g</small></div></li>
 *
 * ページ内に同じ内容の li が複数（PC用・SP用）あるため、値が食い違ったら構造変化とみなして失敗させる。
 * 掲載されているのは「買取価格・税込」（見出し：金・プラチナコンビ買取）で、田中の採用値と揃っている。
 */
class AprePriceParser
{
    /**
     * @return array{date: Carbon, price: string}
     */
    public function parse(string $html): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($document);

        return ['date' => $this->parseDate($xpath), 'price' => $this->parsePalladium($xpath)];
    }

    private function parseDate(DOMXPath $xpath): Carbon
    {
        $nodes = $xpath->query('//p[contains(concat(" ", normalize-space(@class), " "), " timeStamp ")]');
        foreach ($nodes ?: [] as $node) {
            if (preg_match('/(\d{4})\D{1,3}(\d{1,2})\D{1,3}(\d{1,2})(?:\D{1,3}(\d{1,2})\D(\d{2}))?/u', $node->textContent, $m) === 1) {
                return Carbon::create(
                    (int) $m[1], (int) $m[2], (int) $m[3],
                    (int) ($m[4] ?? 0), (int) ($m[5] ?? 0), 0, 'Asia/Tokyo',
                );
            }
        }

        throw new ApreFetchException('アプレのページで相場の発表日時を特定できませんでした（構造変化の可能性）。');
    }

    private function parsePalladium(DOMXPath $xpath): string
    {
        $nodes = $xpath->query(
            '//li[div[contains(concat(" ", normalize-space(@class), " "), " label ")][normalize-space()="パラジウム"]]'
            .'//span[contains(concat(" ", normalize-space(@class), " "), " num ")]'
        );

        $values = [];
        foreach ($nodes ?: [] as $node) {
            $value = preg_replace('/[^0-9.]/', '', $node->textContent);
            if ($value !== '' && preg_match('/^\d+(?:\.\d+)?$/', $value) === 1 && (float) $value > 0) {
                $values[] = $value;
            }
        }

        if ($values === []) {
            throw new ApreFetchException('アプレのページでパラジウムの価格が見つかりませんでした（構造変化の可能性）。');
        }

        if (count(array_unique($values)) > 1) {
            throw new ApreFetchException('アプレのページで複数のパラジウム価格が一致しません（'.implode(' / ', array_unique($values)).'）。');
        }

        return $values[0];
    }
}
