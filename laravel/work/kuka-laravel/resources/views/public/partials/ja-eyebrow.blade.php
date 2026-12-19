{{-- 日本語ページでは、すぐ下の日本語見出しと同じ意味の英字の小見出しを出さない。意味が足されるものだけ日本語に置き換える。データはそのまま。 --}}
@php
    $eyebrowText = (string) ($eyebrowSource ?? '');
    if (($locale ?? '') === 'ja' && preg_match('/^[\x20-\x7E]+$/', $eyebrowText) === 1) {
        $eyebrowText = ($eyebrowJa ?? [])[$eyebrowText] ?? '';
    }
@endphp
@if ($eyebrowText !== '')<span class="{{ $eyebrowClass ?? 'eyebrow' }}">{{ $eyebrowText }}</span>@endif
