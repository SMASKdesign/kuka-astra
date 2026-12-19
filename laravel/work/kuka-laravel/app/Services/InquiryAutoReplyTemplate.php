<?php

namespace App\Services;

use App\Models\Inquiry;

final class InquiryAutoReplyTemplate
{
    public const DEFAULT_SUBJECT = '【KUKA】お問い合わせを受け付けました';

    public const DEFAULT_BODY = <<<'TEXT'
{name} 様

お問い合わせを受け付けました。
内容を確認のうえご連絡いたします。ご返信までお時間をいただく場合があります。

お問い合わせID: {inquiry_id}
お客様区分: {customer_type}
ご用件: {inquiry_type}
お名前: {name}
会社名: {company}
Email: {email}
電話番号: {phone}

お問い合わせ内容:
{message}

このメールは、お問い合わせの受付時に自動送信されています。

{company_name}
TEXT;

    /** @var array<int, string> */
    public const ALLOWED_PLACEHOLDERS = [
        'name',
        'inquiry_id',
        'customer_type',
        'inquiry_type',
        'company_name',
        'company',
        'email',
        'phone',
        'message',
    ];

    /** @return array<int, string> */
    public function unknownPlaceholders(string $template): array
    {
        preg_match_all('/\{([a-z_][a-z0-9_]*)\}/i', $template, $matches);

        return array_values(array_diff(array_unique($matches[1] ?? []), self::ALLOWED_PLACEHOLDERS));
    }

    public function render(string $template, Inquiry $inquiry, string $companyName): string
    {
        $values = $this->values($inquiry, $companyName);

        foreach (['company', 'phone', 'company_name'] as $optional) {
            if ($values[$optional] === '') {
                $template = preg_replace('/^.*\{'.preg_quote($optional, '/').'\}.*(?:\R|$)/m', '', $template) ?? $template;
            }
        }

        $replace = [];
        foreach ($values as $key => $value) {
            $replace['{'.$key.'}'] = $value;
        }

        return rtrim(strtr($template, $replace))."\n";
    }

    public function renderSubject(string $template, Inquiry $inquiry, string $companyName): string
    {
        $replace = [];
        foreach ($this->values($inquiry, $companyName) as $key => $value) {
            $replace['{'.$key.'}'] = $value;
        }

        return trim(strtr($template, $replace));
    }

    /** 自動返信で {message} の代わりに入れる文。本文は管理画面でだけ確認する。 */
    public const MESSAGE_OMITTED = '（なりすまし防止のため、お問い合わせ内容はこのメールには記載していません。）';

    /**
     * 自動返信は、入力されたアドレスへそのまま届く。入力者が書いた文をそのまま載せると、
     * 第三者のアドレスを入れて御社のドメインから任意の文面（詐欺URLなど）を送らせる踏み台になる。
     * そのため本文は載せず、名前などの短い項目もURLらしき部分を除いて短く切る。
     *
     * @return array<string, string>
     */
    private function values(Inquiry $inquiry, string $companyName): array
    {
        return [
            'name' => $this->shortField((string) $inquiry->name, 30),
            'inquiry_id' => (string) $inquiry->getKey(),
            'customer_type' => (string) $inquiry->customer_type,
            'inquiry_type' => (string) $inquiry->category,
            'company_name' => $companyName,
            'company' => $this->shortField((string) $inquiry->company, 60),
            'email' => (string) $inquiry->email,
            'phone' => $this->shortField((string) $inquiry->phone, 30),
            'message' => self::MESSAGE_OMITTED,
        ];
    }

    private function shortField(string $value, int $length): string
    {
        // http://〜、www.〜、example.com のような「リンクになりうる語」を取り除く。
        $value = preg_replace('~\S*(?:://|www\.|\.[a-z]{2,}\b)\S*~iu', '', $value) ?? '';
        $value = trim((string) preg_replace('/\s+/u', ' ', $value));

        return mb_substr($value, 0, $length);
    }
}
