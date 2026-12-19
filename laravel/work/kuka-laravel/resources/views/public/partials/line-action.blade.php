{{--
    LINE の導線。管理画面で有効化され、URLとQRが揃っている場合だけ有効にする。
    PCでは共通QRモーダル、SPでは同じURLへの直接遷移をJSが切り替える。

    使い方（呼び出し側で必ず全部渡す）：
      @include('public.partials.line-action', [
          'lineClass'         => 'button button--line',   // 常に付くクラス
          'lineDisabledClass' => 'is-disabled',           // 無効時だけ足すクラス（省略可）
          'lineBody'          => e($label),               // 中身のHTML（エスケープ済みで渡すこと）
      ])
--}}
@php
    $resolvedLineUrl = trim((string) ($siteSettings['line_url'] ?? ''));
    $resolvedLineQr = trim((string) ($siteSettings['line_qr_url'] ?? ''));
    $resolvedLineEnabled = ($siteSettings['line_enabled'] ?? false) === true
        && $resolvedLineUrl !== ''
        && $resolvedLineQr !== '';
    $resolvedLineClass = trim((string) ($lineClass ?? ''));
@endphp
@if ($resolvedLineEnabled)
    <a class="{{ $resolvedLineClass }}" href="{{ $resolvedLineUrl }}" target="_blank" rel="noopener" data-line-action data-line-qr="{{ $resolvedLineQr }}">{!! $lineBody !!}</a>
@else
    <button type="button" class="{{ trim($resolvedLineClass.' '.(string) ($lineDisabledClass ?? '')) }}" disabled aria-disabled="true" aria-label="{{ $site['ui']['line_unavailable_aria'] }}">{!! $lineBody !!}</button>
@endif
