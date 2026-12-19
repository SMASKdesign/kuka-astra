新しいお問い合わせを受け付けました。

お問い合わせID: {{ $inquiry->getKey() }}
受付日時: {{ $inquiry->created_at?->timezone('Asia/Tokyo')->format('Y-m-d H:i:s') }}
お名前: {{ $inquiry->name }}
Email: {{ $inquiry->email }}
@if (filled($inquiry->phone))
電話番号: {{ $inquiry->phone }}
@endif
お客様区分: {{ $inquiry->customer_type }}
ご用件: {{ $inquiry->category }}

お問い合わせ内容:
{{ $inquiry->message }}

管理画面の「お問い合わせ」から詳細と対応状況を確認してください。
