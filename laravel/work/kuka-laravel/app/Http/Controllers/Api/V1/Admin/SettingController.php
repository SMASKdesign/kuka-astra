<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\InquiryAutoReplyTemplate;
use App\Services\InquiryMailDispatcher;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class SettingController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly InquiryMailDispatcher $mailer,
        private readonly InquiryAutoReplyTemplate $templates,
    ) {}

    public function show(): JsonResponse
    {
        return $this->privateResponse(['data' => $this->item(SiteSetting::current())]);
    }

    public function update(Request $request): JsonResponse
    {
        $setting = SiteSetting::current();
        $submittedFoundedOn = trim((string) $request->input('founded_on', ''));
        $storedFoundedOn = trim((string) ($setting->founded_on ?? ''));
        if ($submittedFoundedOn !== ''
            && $submittedFoundedOn === $storedFoundedOn
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $submittedFoundedOn) !== 1) {
            // Legacy Production rows may contain the formerly accepted Japanese date text.
            // Preserve an unchanged legacy value while still validating every new value as a date.
            ($request->isJson() ? $request->json() : $request->request)->remove('founded_on');
        }
        if ($request->has('corporate_number')) {
            $request->merge(['corporate_number' => trim((string) $request->input('corporate_number'))]);
        }
        if ($request->has('invoice_registration_number')) {
            $request->merge([
                'invoice_registration_number' => strtoupper(trim((string) $request->input('invoice_registration_number'))),
            ]);
        }
        $lineEnabled = $request->has('line_enabled')
            ? $request->boolean('line_enabled')
            : (bool) $setting->line_enabled;
        $data = $request->validate([
            'site_name' => ['nullable', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'representative' => ['nullable', 'string', 'max:255'],
            'founded_on' => ['nullable', 'date'],
            'capital_yen' => ['nullable', 'integer', 'min:0'],
            'corporate_number' => ['nullable', 'regex:/^\d{13}$/'],
            'business_description' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'business_hours' => ['nullable', 'string', 'max:255'],
            'holiday' => ['nullable', 'string', 'max:255'],
            'antique_license' => ['nullable', 'string', 'max:255'],
            'antique_license_authority' => ['nullable', 'string', 'max:255'],
            'antique_license_number' => ['nullable', 'string', 'max:255'],
            'invoice_registration_number' => ['nullable', 'regex:/^T\d{13}$/'],
            'line_enabled' => ['sometimes', 'boolean'],
            'line_url' => [
                Rule::requiredIf($lineEnabled),
                'nullable',
                'url',
                'max:255',
                function (string $attribute, mixed $value, callable $fail): void {
                    if (filled($value) && strtolower((string) parse_url((string) $value, PHP_URL_SCHEME)) !== 'https') {
                        $fail('LINEのURLはHTTPSで入力してください。');
                    }
                },
            ],
            'line_qr' => ['sometimes', 'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'public_url' => ['nullable', 'url', 'max:255'],
            'contact_sending_enabled' => ['sometimes', 'boolean'],
            'smtp_host' => ['sometimes', 'nullable', 'string', 'max:255'],
            'smtp_port' => ['sometimes', 'nullable', 'integer', 'between:1,65535'],
            'smtp_scheme' => ['sometimes', 'nullable', Rule::in(['smtp', 'smtps'])],
            'smtp_username' => ['sometimes', 'nullable', 'string', 'max:255'],
            'smtp_password' => ['sometimes', 'nullable', 'string', 'max:1024'],
            'mail_from_address' => ['sometimes', 'nullable', 'email:rfc', 'max:255'],
            'mail_from_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'inquiry_notification_enabled' => ['required', 'boolean'],
            'inquiry_notification_email' => [
                Rule::requiredIf(fn (): bool => $request->boolean('inquiry_notification_enabled')),
                'nullable',
                'email:rfc',
                'max:255',
            ],
            'inquiry_auto_reply_subject' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, callable $fail): void {
                    $unknown = $this->templates->unknownPlaceholders((string) $value);
                    if ($unknown !== []) {
                        $fail('使用できないプレースホルダーがあります: '.implode(', ', array_map(fn (string $key): string => '{'.$key.'}', $unknown)));
                    }
                },
            ],
            'inquiry_auto_reply_body' => [
                'sometimes',
                'required',
                'string',
                'max:10000',
                function (string $attribute, mixed $value, callable $fail): void {
                    $unknown = $this->templates->unknownPlaceholders((string) $value);
                    if ($unknown !== []) {
                        $fail('使用できないプレースホルダーがあります: '.implode(', ', array_map(fn (string $key): string => '{'.$key.'}', $unknown)));
                    }
                },
            ],
            'inquiry_auto_reply_enabled' => ['required', 'boolean'],
            'inquiry_auto_reply_reply_to' => [
                Rule::requiredIf(fn (): bool => $request->boolean('inquiry_auto_reply_enabled')),
                'nullable',
                'email:rfc',
                'max:255',
            ],
            // Public company profile fields selected in the per-field controls.
            'profile_visible' => ['sometimes', 'array'],
            'profile_visible.*' => [Rule::in(SiteSetting::PROFILE_FIELDS)],
        ], [], [
            'site_name' => 'サイト名',
            'company_name' => '会社名',
            'representative' => '代表取締役',
            'founded_on' => '設立',
            'capital_yen' => '資本金',
            'corporate_number' => '法人番号',
            'business_description' => '事業内容',
            'phone' => '電話番号',
            'email' => 'メールアドレス',
            'address' => '所在地',
            'business_hours' => '営業時間',
            'holiday' => '定休日',
            'antique_license' => '古物商許可番号',
            'antique_license_authority' => '公安委員会',
            'antique_license_number' => '許可番号',
            'invoice_registration_number' => '適格請求書発行事業者登録番号',
            'line_url' => 'LINEのURL',
            'line_enabled' => '公式LINE',
            'line_qr' => 'LINE QR画像',
            'public_url' => '公開サイトのURL',
            'contact_sending_enabled' => '問い合わせ受付',
            'smtp_host' => 'SMTPホスト',
            'smtp_port' => 'SMTPポート',
            'smtp_scheme' => 'SMTP接続方式',
            'smtp_username' => 'SMTPユーザー名',
            'smtp_password' => 'SMTPパスワード',
            'mail_from_address' => '送信元メールアドレス',
            'mail_from_name' => '送信元名',
            'inquiry_notification_enabled' => '問い合わせ通知',
            'inquiry_notification_email' => '問い合わせ通知先メールアドレス',
            'inquiry_auto_reply_enabled' => 'ユーザー自動返信',
            'inquiry_auto_reply_reply_to' => '自動返信 Reply-To メールアドレス',
            'inquiry_auto_reply_subject' => '自動返信件名',
            'inquiry_auto_reply_body' => '自動返信本文',
        ]);

        if ($lineEnabled && ! $request->hasFile('line_qr') && blank($setting->line_qr_path)) {
            throw ValidationException::withMessages([
                'line_qr' => ['公式LINEを有効にするにはQR画像を登録してください。'],
            ]);
        }

        $visible = array_key_exists('profile_visible', $data)
            ? array_values(array_intersect(SiteSetting::PROFILE_FIELDS, $data['profile_visible']))
            : $setting->visibleProfileFields();
        unset($data['profile_visible']);

        $lineSettings = [
            'line_enabled' => $lineEnabled,
            'line_url' => trim((string) ($data['line_url'] ?? $setting->line_url)),
        ];
        if ($request->hasFile('line_qr')) {
            $storedPath = $request->file('line_qr')?->store('line-qr', 'public');
            if (! is_string($storedPath) || $storedPath === '') {
                throw ValidationException::withMessages(['line_qr' => ['QR画像を保存できませんでした。']]);
            }
            $lineSettings['line_qr_path'] = $storedPath;
        }
        unset($data['line_enabled'], $data['line_url'], $data['line_qr']);

        $mailSettings = [
            'inquiry_notification_enabled' => (bool) $data['inquiry_notification_enabled'],
            'inquiry_notification_email' => $data['inquiry_notification_email'] ?? null,
            'inquiry_auto_reply_enabled' => (bool) $data['inquiry_auto_reply_enabled'],
            'inquiry_auto_reply_reply_to' => $data['inquiry_auto_reply_reply_to'] ?? null,
        ];

        $mailStringFields = [
            'smtp_host',
            'smtp_scheme',
            'smtp_username',
            'mail_from_address',
            'mail_from_name',
            'inquiry_auto_reply_subject',
            'inquiry_auto_reply_body',
        ];
        foreach ($mailStringFields as $field) {
            if (array_key_exists($field, $data)) {
                $mailSettings[$field] = $field === 'inquiry_auto_reply_body'
                    ? str_replace(["\r\n", "\r"], "\n", (string) $data[$field])
                    : trim((string) ($data[$field] ?? ''));
            }
        }
        if (array_key_exists('smtp_port', $data)) {
            $mailSettings['smtp_port'] = $data['smtp_port'] === null ? null : (int) $data['smtp_port'];
        }
        if (array_key_exists('contact_sending_enabled', $data)) {
            $mailSettings['contact_sending_enabled'] = (bool) $data['contact_sending_enabled'];
        }

        $smtpPasswordChanged = filled($data['smtp_password'] ?? null);
        if ($smtpPasswordChanged) {
            $mailSettings['smtp_password_encrypted'] = (string) $data['smtp_password'];
        }

        foreach ([
            'contact_sending_enabled',
            'smtp_host',
            'smtp_port',
            'smtp_scheme',
            'smtp_username',
            'smtp_password',
            'mail_from_address',
            'mail_from_name',
            'inquiry_notification_enabled',
            'inquiry_notification_email',
            'inquiry_auto_reply_enabled',
            'inquiry_auto_reply_reply_to',
            'inquiry_auto_reply_subject',
            'inquiry_auto_reply_body',
        ] as $field) {
            unset($data[$field]);
        }

        $before = $this->item($setting);
        $settingValues = array_map(fn ($value): string => (string) ($value ?? ''), $data);
        if (array_key_exists('capital_yen', $data)) {
            $settingValues['capital_yen'] = $data['capital_yen'] === null ? null : (int) $data['capital_yen'];
        }
        $setting->update($settingValues + [
            ...$lineSettings,
            ...$mailSettings,
            'profile_visible' => $visible,
            'updated_by' => $request->user()?->getKey(),
        ]);
        $after = $this->item($setting->refresh());
        $changedKeys = $this->changedKeys($before, $after);
        $this->audit->record(
            'settings.updated',
            $request->user(),
            $setting,
            $this->auditItem($before),
            $this->auditItem($after),
            [
                'changed_keys' => $changedKeys,
                'inquiry_notification_email_changed' => $before['inquiry_notification_email'] !== $after['inquiry_notification_email'],
                'inquiry_auto_reply_reply_to_changed' => $before['inquiry_auto_reply_reply_to'] !== $after['inquiry_auto_reply_reply_to'],
                'smtp_password_changed' => $smtpPasswordChanged,
                'smtp_settings_changed' => collect($changedKeys)->intersect([
                    'smtp_host', 'smtp_port', 'smtp_scheme', 'smtp_username', 'smtp_password_configured', 'mail_from_address', 'mail_from_name',
                ])->isNotEmpty(),
                'notification_settings_changed' => collect($changedKeys)->intersect([
                    'inquiry_notification_enabled', 'inquiry_notification_email',
                ])->isNotEmpty(),
                'auto_reply_template_changed' => collect($changedKeys)->intersect([
                    'inquiry_auto_reply_subject', 'inquiry_auto_reply_body',
                ])->isNotEmpty(),
            ],
        );

        return $this->privateResponse(['data' => $after, 'message' => 'サイト設定を保存しました。']);
    }

    public function testMail(Request $request): JsonResponse
    {
        $data = $request->validate([
            'recipient' => ['nullable', 'email:rfc', 'max:255'],
        ], [], ['recipient' => 'テストメール送信先']);

        $settings = SiteSetting::current();
        $recipient = trim((string) ($data['recipient'] ?? $settings->inquiry_notification_email));
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            throw ValidationException::withMessages([
                'recipient' => ['テストメール送信先を入力するか、問い合わせ通知先を設定してください。'],
            ]);
        }
        if (! $this->mailer->isSmtpConfigured($settings)) {
            return $this->privateResponse([
                'message' => 'SMTP設定が完了していません。保存内容を確認してください。',
            ], 422);
        }

        try {
            $this->mailer->sendTestMail($recipient);
            $result = 'SUCCESS';
            $status = 200;
            $message = 'テストメールを送信しました。';
        } catch (Throwable $error) {
            $result = 'FAILED';
            $status = 502;
            $message = 'テストメールを送信できませんでした。SMTP設定を確認してください。';
            Log::warning('[mail-test] テストメール送信に失敗しました。', [
                'actor_id' => $request->user()?->getKey(),
                'exception_class' => $error::class,
                'occurred_at' => now()->toIso8601String(),
            ]);
        }

        $this->audit->record(
            'mail.test.attempted',
            $request->user(),
            $settings,
            [],
            [],
            ['result' => $result],
        );

        return $this->privateResponse(['message' => $message, 'result' => $result], $status);
    }

    /**
     * @return array<string, mixed>
     */
    private function item(SiteSetting $setting): array
    {
        return [
            'site_name' => $setting->site_name,
            'company_name' => $setting->company_name,
            'representative' => $setting->representative,
            'founded_on' => $setting->founded_on,
            'capital_yen' => $setting->capital_yen,
            'corporate_number' => (string) ($setting->corporate_number ?? ''),
            'business_description' => $setting->business_description,
            'phone' => $setting->phone,
            'email' => $setting->email,
            'address' => $setting->address,
            'business_hours' => $setting->business_hours,
            'holiday' => $setting->holiday,
            'antique_license' => $setting->antique_license,
            'antique_license_authority' => (string) ($setting->antique_license_authority ?? ''),
            'antique_license_number' => (string) ($setting->antique_license_number ?? ''),
            'invoice_registration_number' => (string) ($setting->invoice_registration_number ?? ''),
            'line_url' => $setting->line_url,
            'line_enabled' => (bool) $setting->line_enabled,
            'line_qr_url' => filled($setting->line_qr_path)
                ? Storage::disk('public')->url($setting->line_qr_path)
                : null,
            'public_url' => $setting->public_url,
            'contact_sending_enabled' => (bool) $setting->contact_sending_enabled,
            'smtp_host' => $setting->smtp_host,
            'smtp_port' => $setting->smtp_port,
            'smtp_scheme' => $setting->smtp_scheme ?: 'smtp',
            'smtp_username' => $setting->smtp_username,
            'smtp_password_configured' => $this->mailer->isSmtpPasswordConfigured($setting),
            'mail_from_address' => $setting->mail_from_address,
            'mail_from_name' => $setting->mail_from_name,
            'smtp_configured' => $this->mailer->isSmtpConfigured($setting),
            'contact_sending_ready' => (bool) $setting->contact_sending_enabled && $this->mailer->isSmtpConfigured($setting),
            'inquiry_notification_enabled' => (bool) $setting->inquiry_notification_enabled,
            'inquiry_notification_email' => $setting->inquiry_notification_email,
            'inquiry_auto_reply_enabled' => (bool) $setting->inquiry_auto_reply_enabled,
            'inquiry_auto_reply_reply_to' => $setting->inquiry_auto_reply_reply_to,
            'inquiry_auto_reply_subject' => $setting->inquiry_auto_reply_subject ?: InquiryAutoReplyTemplate::DEFAULT_SUBJECT,
            'inquiry_auto_reply_body' => $setting->inquiry_auto_reply_body ?: InquiryAutoReplyTemplate::DEFAULT_BODY,
            'profile_visible' => $setting->visibleProfileFields(),
            'profile_fields' => SiteSetting::PROFILE_FIELDS,
            'updated_at' => $setting->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function auditItem(array $item): array
    {
        $item['inquiry_notification_email_configured'] = filled($item['inquiry_notification_email'] ?? null);
        $item['inquiry_auto_reply_reply_to_configured'] = filled($item['inquiry_auto_reply_reply_to'] ?? null);
        $item['smtp_host_configured'] = filled($item['smtp_host'] ?? null);
        $item['smtp_username_configured'] = filled($item['smtp_username'] ?? null);
        $item['mail_from_address_configured'] = filled($item['mail_from_address'] ?? null);
        unset(
            $item['inquiry_notification_email'],
            $item['inquiry_auto_reply_reply_to'],
            $item['smtp_host'],
            $item['smtp_username'],
            $item['mail_from_address'],
        );

        return $item;
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<int, string>
     */
    private function changedKeys(array $before, array $after): array
    {
        return collect(array_keys($after))
            ->reject(fn (string $key): bool => $key === 'updated_at')
            ->filter(fn (string $key): bool => ($before[$key] ?? null) !== ($after[$key] ?? null))
            ->values()
            ->all();
    }

    /** @param array<string, mixed> $payload */
    private function privateResponse(array $payload, int $status = 200): JsonResponse
    {
        $response = response()->json($payload, $status);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
