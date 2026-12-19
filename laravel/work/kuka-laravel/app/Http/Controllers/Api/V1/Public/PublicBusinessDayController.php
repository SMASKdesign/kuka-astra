<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\BusinessCalendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * 公開サイト向けの営業カレンダー。当月と翌月の2ヶ月分を、確定した状態で返す。
 * 公開サイト側は定休日の計算をせず、closedDates をそのまま並べればよい。
 */
class PublicBusinessDayController extends Controller
{
    private const MONTHS = 2;

    public function __construct(private BusinessCalendar $calendar) {}

    public function __invoke(Request $request): JsonResponse
    {
        $base = now()->timezone('Asia/Tokyo')->startOfMonth();
        $setting = SiteSetting::current();

        $months = [];
        for ($offset = 0; $offset < self::MONTHS; $offset++) {
            $months[] = $this->calendar->publicMonth($base->copy()->addMonths($offset));
        }

        $payload = [
            'is_configured' => (bool) ($months[0]['is_configured'] ?? false),
            'meta' => [
                'today' => now()->timezone('Asia/Tokyo')->toDateString(),
                'notice' => $setting->calendar_notice,
                'business_hours' => $setting->business_hours,
                'holiday' => $setting->holiday,
            ],
            'weekdays' => BusinessCalendar::WEEKDAYS,
            'closed_weekdays' => $this->calendar->closedWeekdays(),
            'months' => $months,
        ];

        $etag = '"'.sha1((string) json_encode($payload)).'"';
        if ($request->header('If-None-Match') === $etag) {
            return response()->json(null, 304)->setEtag($etag);
        }

        return response()->json($payload)->setEtag($etag)->setPublic()->setMaxAge(300);
    }
}
