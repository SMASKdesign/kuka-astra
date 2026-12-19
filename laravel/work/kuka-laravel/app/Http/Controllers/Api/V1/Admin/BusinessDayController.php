<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessDay;
use App\Models\SiteSetting;
use App\Services\BusinessCalendar;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BusinessDayController extends Controller
{
    public function __construct(
        private BusinessCalendar $calendar,
        private AuditLogger $audit,
    ) {}

    /** 指定月のカレンダー。month を省略すると当月。 */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = Carbon::createFromFormat('Y-m', $data['month'] ?? now()->timezone('Asia/Tokyo')->format('Y-m'))
            ->startOfMonth();

        $setting = SiteSetting::current();

        return response()->json([
            'data' => $this->calendar->month($month),
            'meta' => [
                'weekdays' => BusinessCalendar::WEEKDAYS,
                'calendar_notice' => $setting->calendar_notice,
                'business_hours' => $setting->business_hours,
                'today' => now()->timezone('Asia/Tokyo')->toDateString(),
            ],
        ]);
    }

    /** 定休日の曜日と、カレンダーに添える注意書き。 */
    public function updateWeekly(Request $request): JsonResponse
    {
        $data = $request->validate([
            'closed_weekdays' => ['present', 'array'],
            'closed_weekdays.*' => ['integer', 'between:0,6'],
            'calendar_notice' => ['nullable', 'string', 'max:255'],
        ], [], ['closed_weekdays' => '定休日', 'calendar_notice' => '注意書き']);

        $weekdays = array_values(array_unique(array_map('intval', $data['closed_weekdays'])));
        sort($weekdays);

        DB::transaction(function () use ($data, $request, $weekdays): void {
            $setting = SiteSetting::current();
            $before = ['closed_weekdays' => $setting->closed_weekdays, 'calendar_notice' => $setting->calendar_notice];

            $setting->update([
                'closed_weekdays' => $weekdays,
                'calendar_notice' => $data['calendar_notice'] ?? '',
                // 会社概要等で使う既存の定休日表示は維持する。
                'holiday' => $weekdays === []
                    ? ''
                    : implode('・', array_map(fn (int $day): string => BusinessCalendar::WEEKDAYS[$day], $weekdays)).'曜定休',
            ]);

            $this->audit->record('calendar.weekly_updated', $request->user(), $setting, $before, [
                'closed_weekdays' => $weekdays,
                'calendar_notice' => $setting->calendar_notice,
            ]);
        });

        return response()->json(['data' => ['closed_weekdays' => $weekdays], 'message' => '定休日を保存しました。']);
    }

    /** 1日分の例外を登録・更新する。type=default を送ると例外を取り消す。 */
    public function upsert(Request $request, string $date): JsonResponse
    {
        $day = $this->parseDate($date);
        $data = $request->validate([
            'type' => ['required', Rule::in(['default', 'closed', 'open', 'special'])],
            'note' => ['nullable', 'string', 'max:255'],
            'open_time' => ['nullable', 'date_format:H:i', Rule::requiredIf(fn (): bool => $request->input('type') === 'special')],
            'close_time' => ['nullable', 'date_format:H:i', 'after:open_time', Rule::requiredIf(fn (): bool => $request->input('type') === 'special')],
        ], [], ['type' => '区分', 'note' => '理由', 'open_time' => '開店時刻', 'close_time' => '閉店時刻']);

        $message = DB::transaction(function () use ($data, $day, $request): string {
            $existing = BusinessDay::query()->whereDate('date', $day)->first();
            $before = $existing === null ? [] : $existing->only(['date', 'type', 'note', 'open_time', 'close_time']);

            if ($data['type'] === 'default') {
                $existing?->delete();
                $this->audit->record('calendar.day_cleared', $request->user(), null, $before, [], ['date' => $day->toDateString()]);

                return '通常の営業日に戻しました。';
            }

            $record = BusinessDay::query()->updateOrCreate(['date' => $day->toDateString()], [
                'type' => $data['type'],
                'note' => $data['note'] ?? '',
                'open_time' => $data['type'] === 'special' ? $data['open_time'] : null,
                'close_time' => $data['type'] === 'special' ? $data['close_time'] : null,
                'created_by' => $request->user()?->getKey(),
            ]);

            $this->audit->record(
                'calendar.day_updated',
                $request->user(),
                $record,
                $before,
                $record->only(['date', 'type', 'note', 'open_time', 'close_time']),
            );

            return $day->format('n月j日').'の予定を保存しました。';
        });

        return response()->json([
            'data' => $this->calendar->month($day->copy()->startOfMonth()),
            'message' => $message,
        ]);
    }

    private function parseDate(string $date): Carbon
    {
        $parsed = Carbon::createFromFormat('Y-m-d', $date);
        abort_if($parsed === false, 422, '日付の形式が正しくありません。');

        return $parsed->startOfDay();
    }
}
