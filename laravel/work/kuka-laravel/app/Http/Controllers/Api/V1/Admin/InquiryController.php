<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InquiryController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['unread', 'read', 'handled'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $page = Inquiry::query()
            ->with('handler')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, fn ($query, $keyword) => $query->where(
                fn ($inner) => $inner->where('name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('company', 'like', "%{$keyword}%")
                    ->orWhere('message', 'like', "%{$keyword}%")
            ))
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Inquiry $inquiry) => $this->item($inquiry))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'counts' => [
                    'unread' => Inquiry::query()->where('status', 'unread')->count(),
                    'read' => Inquiry::query()->where('status', 'read')->count(),
                    'handled' => Inquiry::query()->where('status', 'handled')->count(),
                ],
            ],
        ]);
    }

    public function update(Request $request, Inquiry $inquiry): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['unread', 'read', 'handled'])],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ], [], ['status' => '対応状況', 'admin_note' => '社内メモ']);

        $before = $this->auditSnapshot($inquiry);
        $inquiry->update([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? '',
            'handled_by' => $data['status'] === 'handled' ? $request->user()?->getKey() : $inquiry->handled_by,
            'handled_at' => $data['status'] === 'handled' ? ($inquiry->handled_at ?? now()) : null,
        ]);
        $after = $this->item($inquiry->refresh());
        $this->audit->record('inquiry.updated', $request->user(), $inquiry, $before, $this->auditSnapshot($inquiry));

        return response()->json(['data' => $after, 'message' => '対応状況を更新しました。']);
    }

    public function destroy(Request $request, Inquiry $inquiry): JsonResponse
    {
        // 個人情報を含むので、削除は記録に本文を残さない
        $this->audit->record('inquiry.deleted', $request->user(), $inquiry, [], [], [
            'received_at' => $inquiry->created_at?->toIso8601String(),
        ]);
        $inquiry->delete();

        return response()->json(['data' => null, 'message' => 'お問い合わせを削除しました。']);
    }

    /** 操作の追跡に必要な値だけを監査へ渡す。本文・連絡先・メモ・添付は含めない。 */
    private function auditSnapshot(Inquiry $inquiry): array
    {
        return [
            'status' => $inquiry->status,
            'handled_by' => $inquiry->handled_by,
            'handled_at' => $inquiry->handled_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(Inquiry $inquiry): array
    {
        return [
            'id' => $inquiry->getKey(),
            'customer_type' => $inquiry->customer_type,
            'locale' => $inquiry->locale,
            'category' => $inquiry->category,
            'name' => $inquiry->name,
            'company' => $inquiry->company,
            'email' => $inquiry->email,
            'phone' => $inquiry->phone,
            'message' => $inquiry->message,
            'attachments' => $inquiry->attachments ?? [],
            'status' => $inquiry->status,
            'admin_note' => $inquiry->admin_note ?? '',
            'handler' => $inquiry->handler?->name,
            'handled_at' => $inquiry->handled_at?->toIso8601String(),
            'created_at' => $inquiry->created_at?->toIso8601String(),
        ];
    }
}
