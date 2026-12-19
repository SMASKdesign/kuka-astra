<?php

namespace App\Services;

use App\Models\BusinessDay;
use App\Models\SiteSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * 定休日（曜日の繰り返し）と例外日を合成して、その月が休みか営業かを確定させる。
 * 管理画面も公開APIも、判定はここだけを通す。
 */
class BusinessCalendar
{
    public const WEEKDAYS = ['日', '月', '火', '水', '木', '金', '土'];

    /** 既定の定休日。設定が未入力のときに使う（＝休みなし） */
    private const DEFAULT_CLOSED_WEEKDAYS = [];

    /**
     * 指定月の全日を、確定した状態つきで返す。
     *
     * @return array{
     *   month: string, label: string, is_configured: bool, closed_weekdays: array<int, int>,
     *   days: array<int, array<string, mixed>>
     * }
     */
    public function month(Carbon $month): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $configuration = $this->configuration();
        $closedWeekdays = $configuration['closed_weekdays'];
        $exceptions = $this->exceptionsBetween($start, $end);

        $days = [];
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $days[] = $this->resolve($date, $closedWeekdays, $exceptions->get($date->toDateString()));
        }

        return [
            'month' => $start->format('Y-m'),
            'label' => $start->format('Y年n月'),
            'is_configured' => $configuration['is_configured'],
            'closed_weekdays' => $closedWeekdays,
            'days' => $days,
        ];
    }

    /**
     * 公開サイト向け。休業日と時間変更日だけを取り出す。
     *
     * @return array{month: string, label: string, is_configured: bool, closedDates: array<int, array<string, mixed>>, specialDates: array<int, array<string, mixed>>}
     */
    public function publicMonth(Carbon $month): array
    {
        $resolved = $this->month($month);
        $days = collect($resolved['days']);

        return [
            'month' => $resolved['month'],
            'label' => $resolved['label'],
            'is_configured' => $resolved['is_configured'],
            'closedDates' => $days->where('is_closed', true)->map(fn (array $day): array => [
                'date' => $day['date'],
                'weekday' => $day['weekday_label'],
                'note' => $day['note'],
                // 毎週の定休日か、その日だけの臨時休業か。理由を並べるのは後者だけでよい。
                'is_exception' => $day['is_exception'],
            ])->values()->all(),
            'specialDates' => $days->where('type', 'special')->map(fn (array $day): array => [
                'date' => $day['date'],
                'weekday' => $day['weekday_label'],
                'note' => $day['note'],
                'open_time' => $day['open_time'],
                'close_time' => $day['close_time'],
            ])->values()->all(),
        ];
    }

    /**
     * @return array<int, int>
     */
    public function closedWeekdays(): array
    {
        return $this->configuration()['closed_weekdays'];
    }

    /**
     * null は未設定、空配列は「曜日定休日なし」を明示保存した状態として区別する。
     *
     * @return array{is_configured: bool, closed_weekdays: array<int, int>}
     */
    private function configuration(): array
    {
        $stored = SiteSetting::current()->closed_weekdays;

        return [
            'is_configured' => is_array($stored),
            'closed_weekdays' => is_array($stored)
                ? array_values(array_map('intval', $stored))
                : self::DEFAULT_CLOSED_WEEKDAYS,
        ];
    }

    /**
     * @param  array<int, int>  $closedWeekdays
     * @return array<string, mixed>
     */
    private function resolve(Carbon $date, array $closedWeekdays, ?BusinessDay $exception): array
    {
        $weeklyClosed = in_array($date->dayOfWeek, $closedWeekdays, true);

        // 例外があればそれが優先。無ければ定休日の設定に従う。
        $isClosed = match ($exception?->type) {
            'closed' => true,
            'open', 'special' => false,
            default => $weeklyClosed,
        };

        $note = $exception?->note ?? '';
        if ($note === '' && $isClosed && $exception === null) {
            $note = '定休日';
        }

        return [
            'date' => $date->toDateString(),
            'day' => $date->day,
            'weekday' => $date->dayOfWeek,
            'weekday_label' => self::WEEKDAYS[$date->dayOfWeek],
            'type' => $exception?->type,                  // 例外が無ければ null
            'is_closed' => $isClosed,
            'is_weekly_closed' => $weeklyClosed,
            'is_exception' => $exception !== null,
            'note' => $note,
            'open_time' => $exception?->open_time === null ? null : substr((string) $exception->open_time, 0, 5),
            'close_time' => $exception?->close_time === null ? null : substr((string) $exception->close_time, 0, 5),
        ];
    }

    /**
     * @return Collection<string, BusinessDay>
     */
    private function exceptionsBetween(Carbon $start, Carbon $end): Collection
    {
        return BusinessDay::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy(fn (BusinessDay $day): string => $day->date->toDateString());
    }
}
