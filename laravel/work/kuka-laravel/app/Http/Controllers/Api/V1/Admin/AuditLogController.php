<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Inquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $page = AuditLog::query()
            ->with('actor')
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['q'] ?? null, fn ($query, $keyword) => $query->where(
                fn ($inner) => $inner->where('action', 'like', "%{$keyword}%")
                    ->orWhereHas('actor', fn ($actor) => $actor->where('name', 'like', "%{$keyword}%")->orWhere('username', 'like', "%{$keyword}%"))
            ))
            ->latest('id')
            ->paginate(30);

        return response()->json([
            'data' => $page->getCollection()->map(fn (AuditLog $log): array => [
                'id' => $log->getKey(),
                'action' => $log->action,
                'actor' => $log->actor?->name ?? 'システム',
                'subject_type' => $log->subject_type === null ? null : class_basename($log->subject_type),
                'subject_id' => $log->subject_id,
                'before' => $this->safePayload($log, $log->before_json),
                'after' => $this->safePayload($log, $log->after_json),
                'metadata' => $this->safePayload($log, $log->metadata_json, true),
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                // 絞り込み用に、実際に記録されている操作の種類を返す
                'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action')->values(),
            ],
        ]);
    }

    /** 過去に保存された問い合わせの個人情報もAPIから返さない。 */
    private function safePayload(AuditLog $log, ?array $payload, bool $metadata = false): ?array
    {
        $isInquiry = str_starts_with($log->action, 'inquiry.')
            || $log->subject_type === Inquiry::class
            || $log->subject_type === (new Inquiry)->getMorphClass()
            || $log->subject_type === 'Inquiry';

        if (! $isInquiry || $payload === null) {
            return $payload;
        }

        return Arr::only($payload, $metadata ? ['received_at'] : ['status', 'handled_by', 'handled_at']);
    }
}
