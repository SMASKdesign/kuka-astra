<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Services\InquiryMailDispatcher;
use App\Support\PublicSite\PublicFixtureRepository;
use App\Support\PublicSite\PublicPublicationPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * 公開サイトのフォームからの問い合わせ受信。
 *
 * 公開サイトは4言語あるので、区分と用件は**コード**で受け取り、
 * 保存するときに日本語へ直す。管理画面はどの言語から来ても日本語で一覧できる。
 * 何語で書かれた本文かは locale に残るので、返信の言語はそれで判断する。
 *
 * 通知メールと自動返信は管理画面のサイト設定で制御する。
 * 添付ファイルは未実装のため、公開サイト側にも出していない。
 */
class PublicInquiryController extends Controller
{
    /** お客様区分。コード => 管理画面に出す日本語 */
    private const CUSTOMER_TYPES = [
        'individual' => '個人',
        'corporate' => '法人',
    ];

    /** ご用件。コード => 管理画面に出す日本語 */
    private const CATEGORIES = [
        'items' => '買取品目について',
        'visit' => 'ご来店について',
        'business' => '法人・大量取引について',
        'privacy' => '個人情報・開示等に関するお問い合わせ',
        'other' => 'その他',
    ];

    public function __construct(
        private readonly InquiryMailDispatcher $mailer,
        private readonly PublicPublicationPolicy $publication,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        if (! $this->mailer->isContactSendingReady()) {
            return response()->json([
                'message' => '現在、お問い合わせを受け付けることができません。',
            ], 503);
        }

        // ハニーポット：人には見えない項目に入力があればボットとみなす。
        // 保存はせず、相手には成功したように見せる（失敗を返すと当て推量の材料になるため）。
        if ($request->filled('website')) {
            Log::info('[inquiry] ハニーポットに反応したため破棄しました。', ['ip' => $request->ip()]);

            return response()->json(['message' => 'お問い合わせを受け付けました。'], 201);
        }

        $data = $request->validate([
            'customer_type' => ['required', Rule::in(array_keys(self::CUSTOMER_TYPES))],
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'locale' => ['required', Rule::in(PublicFixtureRepository::LOCALES)],
            'name' => ['required', 'string', 'max:100'],
            'company' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'agreed' => ['accepted'],
        ], [], [
            'customer_type' => 'お客様区分',
            'category' => 'ご用件',
            'name' => 'お名前',
            'email' => 'メールアドレス',
            'phone' => '電話番号',
            'message' => 'お問い合わせ内容',
            'agreed' => 'プライバシーポリシーへの同意',
        ]);

        $publication = $this->publication->status($data['locale'], 'contact');
        if (! $this->publication->isPublished($publication)) {
            return response()->json([
                'message' => 'この言語では現在、お問い合わせを受け付けていません。',
            ], 403);
        }

        $inquiry = Inquiry::query()->create([
            'customer_type' => self::CUSTOMER_TYPES[$data['customer_type']],
            'category' => self::CATEGORIES[$data['category']],
            'locale' => $data['locale'],
            'name' => $data['name'],
            'company' => $data['company'] ?? null,
            'email' => $data['email'],
            'phone' => $data['phone'],
            'message' => $data['message'],
            'agreed' => true,
            'status' => 'unread',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
        ]);

        // Inquiry DB record is the canonical receipt. Mail is a secondary
        // notification channel, so each delivery is attempted independently.
        $this->attemptMail($inquiry, 'admin_notification', fn () => $this->mailer->sendAdminNotification($inquiry));
        $this->attemptMail($inquiry, 'auto_reply', fn () => $this->mailer->sendAutoReply($inquiry));

        Log::info('[inquiry] 受信しました。', ['id' => $inquiry->getKey(), 'locale' => $data['locale']]);

        return response()->json([
            'data' => ['id' => $inquiry->getKey()],
            'message' => 'お問い合わせを受け付けました。',
        ], 201);
    }

    private function attemptMail(Inquiry $inquiry, string $mailType, callable $send): void
    {
        try {
            $send();
        } catch (Throwable $error) {
            // Do not log the exception message: transport errors can contain
            // credentials or recipient data. The class is enough to classify it.
            Log::error('[inquiry] メール送信に失敗しました。', [
                'inquiry_id' => $inquiry->getKey(),
                'mail_type' => $mailType,
                'exception_class' => $error::class,
                'occurred_at' => now()->toIso8601String(),
            ]);
        }
    }
}
