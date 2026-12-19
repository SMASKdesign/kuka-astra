<?php

namespace App\Support\PublicSite;

use App\Services\BusinessCalendar;
use App\Support\PublicSite\Feeds\NoticeFeed;
use App\Support\PublicSite\Feeds\PriceFeed;
use App\Support\PublicSite\Feeds\SettingFeed;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * 公開サイトに渡すデータを組み立てる。
 *
 * 役割分担ははっきり分けてある。
 *   - 文言（見出し・ラベル・説明文）… resources/data/public/{locale}/*.json（言語ごとに翻訳済み）
 *   - 値（価格・お知らせ・会社情報・営業日）… データベース（管理画面が唯一の入力口）
 *
 * 原稿は日本語1本しか持っていないので、お知らせの本文などは全言語で日本語のまま出す。
 * 一方、金属名や品位名のように「同じものを各言語で言い換えるだけ」のものは
 * JSON 側の labels を引き当てて翻訳する。引き当たらなければ DB の値をそのまま使う。
 *
 * 値が未入力のときは、その項目を出さない。空欄や作り物を掲載しないための方針。
 */
final class PublicContentComposer
{
    public function __construct(
        private readonly PriceFeed $prices,
        private readonly NoticeFeed $notices,
        private readonly SettingFeed $settings,
        private readonly BusinessCalendar $calendar,
    ) {}

    /**
     * @param  array<string, array<string, mixed>>  $data 読み込み済みの文言
     * @return array<string, array<string, mixed>>
     */
    public function compose(array $data): array
    {
        $settings = $this->settings->values();

        if (isset($data['prices'])) {
            $data['prices'] = $this->composePrices($data['prices']);
        }
        if (isset($data['news'])) {
            $data['news'] = $this->composeNews($data['news'], $settings);
        }
        if (isset($data['company'])) {
            $data['company'] = $this->composeCompany($data['company'], $settings);
        }
        if (isset($data['contact'])) {
            $data['contact'] = $this->composeContact($data['contact'], $settings);
        }
        if (isset($data['footer'])) {
            $data['footer'] = $this->composeFooter($data['footer'], $settings);
        }

        return $data;
    }

    /**
     * 管理画面のサイト設定。ビューやリンク先の組み立てから直接参照する。
     *
     * @return array<string, string>
     */
    public function settings(): array
    {
        return $this->settings->values();
    }

    /**
     * 価格は DB の公開スナップショットだけを使い、名前だけ言語ごとに差し替える。
     *
     * @param  array<string, mixed>  $copy
     * @return array<string, mixed>
     */
    private function composePrices(array $copy): array
    {
        $feed = $this->prices->payload();
        $metalLabels = Arr::get($copy, 'labels.metals', []);
        $gradeLabels = Arr::get($copy, 'labels.grades', []);

        $localize = function (array $metal) use ($metalLabels, $gradeLabels): array {
            $label = $metalLabels[$metal['code']] ?? [];

            $metal['name'] = $label['name'] ?? $metal['name'];
            $metal['unit'] = $label['unit'] ?? $metal['unit'];
            $metal['grades'] = collect($metal['grades'])->map(function (array $grade) use ($gradeLabels): array {
                // 管理画面で追加された品位には訳が無い。その場合は入力された表記をそのまま出す。
                if (!($grade['custom_name'] ?? false)) {
                    $grade['display_name'] = $gradeLabels[$grade['code']] ?? $grade['display_name'];
                }

                return $grade;
            })->all();

            return $metal;
        };
        $metals = array_map($localize, $feed['baseline_metals']);

        $copy['metals'] = $metals;
        // Parent visibility belongs to each published tier. Do not synthesize a
        // hidden metal from another tier's structure.
        $copy['price_categories'] = array_map(
            fn (array $category): array => array_map($localize, $category),
            $feed['price_categories']
        );
        $categoryKeys = ['trade' => 'business', 'retail' => 'sales', 'consumer' => 'general'];
        $copy['price_types'] = array_map(function (array $type) use ($feed, $categoryKeys): array {
            $type['category'] = $categoryKeys[$type['code']] ?? $type['code'];
            $type['has_data'] = !empty($feed['price_categories'][$type['category']]);
            return $type;
        }, $copy['price_types'] ?? []);
        $priceTypeOrder = array_flip(['business', 'general', 'sales']);
        usort($copy['price_types'], static fn (array $left, array $right): int =>
            ($priceTypeOrder[$left['category']] ?? PHP_INT_MAX)
            <=> ($priceTypeOrder[$right['category']] ?? PHP_INT_MAX)
        );
        $copy['meta'] = [
            ...($copy['meta'] ?? []),
            'updatedAt' => $this->formatDateTime($feed['meta']['updatedAt']),
            'has_data' => $metals !== [],
        ];
        unset($copy['labels']);

        return $copy;
    }

    /**
     * お知らせ本体と営業カレンダーを DB から入れる。カテゴリは言語ごとのラベルを当てる。
     *
     * @param  array<string, mixed>  $copy
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function composeNews(array $copy, array $settings): array
    {
        $categoryLabels = collect($copy['categories'] ?? [])->keyBy('code');

        $items = $this->notices->items()->map(function (array $item) use ($categoryLabels): array {
            $item['category'] = $categoryLabels->get($item['category_code'])['label'] ?? $item['category'];

            return $item;
        })->values()->all();

        // 管理画面で実際に使われているカテゴリだけ残す。押しても何も出ない絞り込みを並べない。
        $usedCodes = collect($items)->pluck('category_code')->unique();
        $copy['categories'] = collect($copy['categories'] ?? [])
            ->filter(fn (array $category): bool => $usedCodes->contains($category['code']))
            ->values()
            ->all();

        $copy['items'] = $items;
        $copy['calendar'] = $this->composeCalendar($copy, $settings);
        $copy['meta'] = [
            ...($copy['meta'] ?? []),
            'has_data' => $items !== [],
        ];

        return $copy;
    }

    /**
     * 当月のカレンダー。休業日は日付の数字だけを渡す（画面側は月グリッドに並べるだけ）。
     *
     * @param  array<string, mixed>  $copy
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function composeCalendar(array $copy, array $settings): array
    {
        $base = now()->timezone('Asia/Tokyo')->startOfMonth();
        $month = $this->calendar->publicMonth($base);
        $closed = collect($month['closedDates']);

        $format = (string) Arr::get($copy, 'copy.calendar_month_format', '{year}年{month}月');

        return [
            'month' => str_replace(['{year}', '{month}'], [$base->format('Y'), $base->format('n')], $format),
            'isConfigured' => (bool) $month['is_configured'],
            'weekdays' => Arr::get($copy, 'calendar_weekdays', BusinessCalendar::WEEKDAYS),
            // 画面が実際の月を組めるように、1日の曜日と日数を渡す（固定の升目を並べない）
            'firstWeekday' => (int) $base->dayOfWeek,
            'daysInMonth' => (int) $base->daysInMonth,
            'closedDates' => $closed->map(fn (array $day): int => $this->dayNumber($day['date']))->values()->all(),
            // 休業の理由は日付とセットで並べる（代表指示：理由を出す）。
            // 毎週の定休日は notice に一言で出るので、ここには臨時の休業だけを並べる。
            'closedNotes' => $closed
                ->filter(fn (array $day): bool => $day['is_exception'] && trim((string) $day['note']) !== '')
                ->map(fn (array $day): string => $this->formatDay($day['date']).' '.trim((string) $day['note']))
                ->values()
                ->all(),
            'specialNotes' => collect($month['specialDates'])
                ->map(fn (array $day): string => $this->specialLine($day))
                ->values()
                ->all(),
            'notice' => (string) ($settings['calendar_notice'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $day
     */
    private function specialLine(array $day): string
    {
        $open = trim((string) $day['open_time']);
        $close = trim((string) $day['close_time']);
        $note = trim((string) $day['note']);

        $time = $open === '' && $close === '' ? '' : $open.'-'.$close;
        $line = $this->formatDay((string) $day['date']).' '.$time;

        return trim($note === '' ? $line : $line.'（'.$note.'）');
    }

    /**
     * 会社概要・アクセス・許認可。未入力の行は出さない。
     *
     * @param  array<string, mixed>  $copy
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function composeCompany(array $copy, array $settings): array
    {
        $labels = collect(Arr::get($copy, 'profile_labels', []))->keyBy('key');
        $profile = $labels
            ->map(function (array $field, string $key) use ($settings): ?array {
                if ($key === 'antique_license') {
                    $authority = trim((string) ($settings['antique_license_authority'] ?? ''));
                    $number = trim((string) ($settings['antique_license_number'] ?? ''));
                    if ($authority === '' || $number === '') {
                        return null;
                    }

                    return ['label' => $field['label'], 'value' => $authority.' '.$number];
                }

                $value = trim((string) ($settings[$key] ?? ''));
                if ($value === '') {
                    return null;
                }

                if ($key === 'capital_yen') {
                    if (preg_match('/^\d+$/', $value) !== 1) {
                        return null;
                    }
                    $value = number_format((int) $value).'円';
                } elseif ($key === 'founded_on') {
                    $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                    if ($date !== false && $date->format('Y-m-d') === $value) {
                        $value = $date->format('Y年n月j日');
                    }
                }

                return ['label' => $field['label'], 'value' => $value];
            })
            ->filter()
            ->values()
            ->all();

        $copy['profile'] = $profile;
        $copy['store'] = [
            ...($copy['store'] ?? []),
            'name' => trim((string) ($settings['company_name'] ?? '')),
            'address' => trim((string) ($settings['address'] ?? '')),
        ];
        $copy['licenses'] = [];

        $copy['meta'] = [
            ...($copy['meta'] ?? []),
            'has_data' => $profile !== [],
        ];
        unset($copy['profile_labels'], $copy['confirmed_profile'], $copy['confirmed_store'], $copy['assurances']);

        return $copy;
    }

    /**
     * 相談方法の連絡先。番号や URL が入っていないものは「準備中」の文言のまま出す。
     *
     * @param  array<string, mixed>  $copy
     * @param  array<string, string>  $settings
     * @return array<string, mixed>
     */
    private function composeContact(array $copy, array $settings): array
    {
        // その口が使えるかは、連絡先そのものが入っているかで決める。
        // 営業時間は電話番号に添える補足なので、単独では「電話で相談できる」根拠にならない。
        $lineAvailable = ($settings['line_enabled'] ?? false) === true
            && ($settings['line_url'] ?? '') !== ''
            && ($settings['line_qr_url'] ?? '') !== '';
        $hidePhone = (bool) ($copy['hide_phone'] ?? false);
        $available = [
            'line' => $lineAvailable,
            'phone' => ! $hidePhone && ($settings['phone'] ?? '') !== '',
            'store' => ($settings['address'] ?? '') !== '',
        ];

        $details = [
            // LINE は URL を本文に出さない。押せるかどうかだけ画面に伝える。
            'line' => '',
            'phone' => trim(($settings['phone'] ?? '').'  '.($settings['business_hours'] ?? '')),
            'store' => $settings['address'] ?? '',
        ];

        $copy['methods'] = collect($copy['methods'] ?? [])->map(function (array $method) use ($available, $details): array {
            $key = (string) $method['key'];

            $method['available'] = $available[$key] ?? false;
            $method['detail'] = $method['available'] ? trim((string) ($details[$key] ?? '')) : '';

            return $method;
        })
            // LINEはOFF状態を明示する既存UIを残す。未確認の電話番号はカードごと出さない。
            ->filter(fn (array $method): bool => $method['key'] === 'line' || $method['available'])
            ->values()
            ->all();

        $copy['line_url'] = $lineAvailable ? $settings['line_url'] : null;
        unset($copy['confirmed_address'], $copy['hide_phone']);

        return $copy;
    }

    /**
     * フッターの連絡導線。設定が入っている口だけ有効にする。
     *
     * @param  array<string, mixed>  $copy
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function composeFooter(array $copy, array $settings): array
    {
        $contactOrder = ['line' => 0, 'store' => 1, 'phone' => 2, 'contact' => 3];
        $links = collect(Arr::get($copy, 'contact.links', []))->map(function (array $link) use ($settings): array {
            $key = $link['contact_key'] ?? (($link['page_key'] ?? null) === 'contact' ? 'contact' : null);
            if ($key === null) {
                return $link;
            }

            $lineAvailable = ($settings['line_enabled'] ?? false) === true
                && ($settings['line_url'] ?? '') !== ''
                && ($settings['line_qr_url'] ?? '') !== '';
            $link['is_line'] = $key === 'line';
            $link['contact_kind'] = $key;
            $link['href'] = match ($key) {
                'line' => $lineAvailable ? $settings['line_url'] : null,
                'phone' => ($settings['phone'] ?? '') === '' ? null : 'tel:'.preg_replace('/[^0-9+]/', '', $settings['phone']),
                default => null,
            };
            $link['phone_display'] = $key === 'phone' && ($settings['phone'] ?? '') !== ''
                ? $settings['phone']
                : null;
            $link['enabled'] = match ($key) {
                'store' => ($settings['address'] ?? '') !== '',
                'contact' => ($settings['contact_sending_enabled'] ?? false) === true,
                default => $link['href'] !== null,
            };
            unset($link['contact_key']);

            return $link;
        })->sortBy(fn (array $link): int => $contactOrder[$link['contact_kind'] ?? ''] ?? 99)->values()->all();

        $copy['contact']['links'] = $links;

        $copy['legal']['copyright'] = '© '.now()->timezone('Asia/Tokyo')->format('Y').' Kuka Precious Metals Japan. All rights reserved.';

        return $copy;
    }

    private function formatDateTime(?string $value): string
    {
        return $value === null ? '' : Carbon::parse($value)->timezone('Asia/Tokyo')->format('Y-m-d H:i');
    }

    private function formatDay(string $date): string
    {
        return Carbon::parse($date)->timezone('Asia/Tokyo')->format('n/j');
    }

    private function dayNumber(string $date): int
    {
        return (int) Carbon::parse($date)->timezone('Asia/Tokyo')->format('j');
    }
}
