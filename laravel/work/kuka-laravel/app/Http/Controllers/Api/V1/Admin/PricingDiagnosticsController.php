<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Metal;
use App\Services\Pricing\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

final class PricingDiagnosticsController extends Controller
{
    public function __invoke(PricingService $pricing): JsonResponse
    {
        $slot = DB::table('pricing_update_slots')->orderByDesc('due_at')->orderByDesc('id')->first();
        $readings = $slot ? json_decode($slot->readings, true, 512, JSON_THROW_ON_ERROR) : [];
        $confirmed = $slot ? json_decode($slot->confirmed, true, 512, JSON_THROW_ON_ERROR) : [];

        return response()->json(['data' => Metal::query()->whereIn('code', ['GOLD', 'SILVER', 'PLATINUM', 'PALLADIUM'])
            ->orderBy('sort_order')->get()->map(function (Metal $metal) use ($pricing, $slot, $readings, $confirmed): array {
                $source = $pricing->source($metal);
                $quote = DB::table('pricing_quotes')->where('metal_id', $metal->id)->where('source', $source)
                    ->orderByDesc('fetched_at')->orderByDesc('id')->first();
                $fetch = DB::table('price_fetch_logs')->where('metal_id', $metal->id)->where('source', $source)
                    ->orderByDesc('id')->first();
                $reading = $readings[$metal->code] ?? null;

                // Never return arbitrary log/error text: upstream exception messages may contain URLs or credentials.
                return [
                    'metal' => $metal->code,
                    'source' => $source === 'netjapan' ? 'NetJapan' : 'Tanaka',
                    'price' => $quote?->price,
                    'source_published_at' => $quote?->source_published_at,
                    'fetched_at' => $quote?->fetched_at,
                    'fetch_status' => $fetch?->status ?? 'not_recorded',
                    'fetch_logged_at' => $fetch?->created_at,
                    'slot_key' => $slot?->slot_key,
                    'slot_status' => $slot?->status,
                    'slot_attempts' => $slot?->attempts,
                    'slot_last_attempt_at' => $slot?->last_attempt_at,
                    'read_count' => (int) ($reading['count'] ?? 0),
                    'two_read_match' => isset($confirmed[$metal->code]),
                    'has_error' => $fetch?->status === 'failed' || isset($reading['error']),
                ];
            })->values()]);
    }
}
