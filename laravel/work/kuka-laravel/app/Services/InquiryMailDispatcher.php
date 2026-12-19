<?php

namespace App\Services;

use App\Mail\AdminMailConfigurationTest;
use App\Mail\AdminInquiryNotification;
use App\Mail\CustomerInquiryAutoReply;
use App\Models\Inquiry;
use App\Models\SiteSetting;
use Illuminate\Mail\MailManager;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;
use UnexpectedValueException;

class InquiryMailDispatcher
{
    private const RUNTIME_MAILER = 'kuka_admin_smtp';

    /** 自動返信の上限。同じアドレスへは1日3通まで、サイト全体では1日50通まで。 */
    private const AUTO_REPLY_PER_RECIPIENT_PER_DAY = 3;

    private const AUTO_REPLY_PER_DAY = 50;

    public function __construct(private readonly InquiryAutoReplyTemplate $templates) {}

    public function isContactSendingReady(): bool
    {
        $settings = SiteSetting::current();

        return (bool) $settings->contact_sending_enabled && $this->isSmtpConfigured($settings);
    }

    public function isSmtpConfigured(?SiteSetting $settings = null): bool
    {
        $settings ??= SiteSetting::current();

        return trim((string) $settings->smtp_host) !== ''
            && is_int($settings->smtp_port)
            && $settings->smtp_port >= 1
            && $settings->smtp_port <= 65535
            && in_array($settings->smtp_scheme, ['smtp', 'smtps'], true)
            && trim((string) $settings->smtp_username) !== ''
            && $this->isSmtpPasswordConfigured($settings)
            && filter_var($settings->mail_from_address, FILTER_VALIDATE_EMAIL) !== false
            && trim((string) $settings->mail_from_name) !== '';
    }

    public function isSmtpPasswordConfigured(SiteSetting $settings): bool
    {
        try {
            return trim((string) $settings->smtp_password_encrypted) !== '';
        } catch (Throwable) {
            return false;
        }
    }

    public function sendAdminNotification(Inquiry $inquiry): void
    {
        $settings = SiteSetting::current();
        if (! $settings->inquiry_notification_enabled) {
            return;
        }

        $recipient = $this->requiredEmail(
            $settings->inquiry_notification_email,
            '問い合わせ通知先メールアドレス',
        );

        $this->send($settings, $recipient, new AdminInquiryNotification($inquiry));
    }

    public function sendAutoReply(Inquiry $inquiry): void
    {
        $settings = SiteSetting::current();
        if (! $settings->inquiry_auto_reply_enabled) {
            return;
        }

        $replyTo = $this->requiredEmail(
            $settings->inquiry_auto_reply_reply_to,
            '自動返信Reply-Toメールアドレス',
        );
        $companyName = trim((string) ($settings->company_name ?: $settings->site_name));
        $subjectTemplate = trim((string) ($settings->inquiry_auto_reply_subject ?: InquiryAutoReplyTemplate::DEFAULT_SUBJECT));
        $template = (string) ($settings->inquiry_auto_reply_body ?: InquiryAutoReplyTemplate::DEFAULT_BODY);
        $subject = $this->templates->renderSubject($subjectTemplate, $inquiry, $companyName);
        $body = $this->templates->render($template, $inquiry, $companyName);

        // 同じ宛先への連続送信と、1日の総数に上限を設ける。超えたら自動返信だけ送らない
        // （問い合わせの保存と管理者への通知はそのまま行われる）。宛先はログに残さない。
        $recipientKey = 'inquiry-auto-reply:to:'.hash('sha256', mb_strtolower(trim((string) $inquiry->email)));
        $dailyKey = 'inquiry-auto-reply:daily';
        if (RateLimiter::tooManyAttempts($recipientKey, self::AUTO_REPLY_PER_RECIPIENT_PER_DAY)
            || RateLimiter::tooManyAttempts($dailyKey, self::AUTO_REPLY_PER_DAY)) {
            Log::warning('[inquiry] 自動返信の送信上限に達したため送信しませんでした。', ['inquiry_id' => $inquiry->getKey()]);

            return;
        }
        RateLimiter::hit($recipientKey, 86400);
        RateLimiter::hit($dailyKey, 86400);

        $this->send(
            $settings,
            $inquiry->email,
            new CustomerInquiryAutoReply($inquiry, $replyTo, $subject, $body),
        );
    }

    public function sendTestMail(string $recipient): void
    {
        $settings = SiteSetting::current();
        $recipient = $this->requiredEmail($recipient, 'テストメール送信先');

        $this->send($settings, $recipient, new AdminMailConfigurationTest);
    }

    private function send(SiteSetting $settings, string $recipient, Mailable $mailable): void
    {
        if (! $this->isSmtpConfigured($settings)) {
            throw new UnexpectedValueException('SMTP設定が完了していません。');
        }

        config()->set('mail.mailers.'.self::RUNTIME_MAILER, [
            'transport' => 'smtp',
            'scheme' => $settings->smtp_scheme,
            'host' => $settings->smtp_host,
            'port' => $settings->smtp_port,
            'username' => $settings->smtp_username,
            'password' => $settings->smtp_password_encrypted,
            'timeout' => 10,
            'from' => [
                'address' => $settings->mail_from_address,
                'name' => $settings->mail_from_name,
            ],
        ]);

        /** @var MailManager $manager */
        $manager = app('mail.manager');
        $manager->purge(self::RUNTIME_MAILER);

        try {
            Mail::mailer(self::RUNTIME_MAILER)->to($recipient)->send($mailable);
        } finally {
            $manager->purge(self::RUNTIME_MAILER);
            config()->set('mail.mailers.'.self::RUNTIME_MAILER, null);
        }
    }

    private function requiredEmail(mixed $value, string $label): string
    {
        $email = trim((string) $value);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new UnexpectedValueException($label.'が設定されていません。');
        }

        return $email;
    }
}
