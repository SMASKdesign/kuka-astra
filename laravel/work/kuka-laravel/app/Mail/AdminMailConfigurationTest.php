<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminMailConfigurationTest extends Mailable
{
    use Queueable, SerializesModels;

    public function envelope(): Envelope
    {
        return new Envelope(subject: '【KUKA】メール設定テスト');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.inquiries.admin-configuration-test');
    }

    /** @return array<int, mixed> */
    public function attachments(): array
    {
        return [];
    }
}
