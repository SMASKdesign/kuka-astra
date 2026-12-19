<?php

namespace App\Mail;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminInquiryNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Inquiry $inquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->inquiry->email)],
            subject: '【KUKA】新しいお問い合わせを受け付けました',
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.inquiries.admin-notification');
    }

    /** @return array<int, mixed> */
    public function attachments(): array
    {
        return [];
    }
}
