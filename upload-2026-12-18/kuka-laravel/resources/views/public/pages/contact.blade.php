@extends('public.layouts.app')
@php
    $seo = $site['seo']['contact'];
    $hero = $contact['copy']['hero'];
    $methodIcons = ['line' => 'line', 'phone' => 'phone', 'store' => 'store'];
@endphp
@section('content')
    <div class="hq-scene hq-scene--contact">
    @include('public.partials.hero', ['hero' => array_replace($hero, ['image' => 'images/pages/contact-background-hq-2x-20260917.webp', 'width' => 3792, 'height' => 5132])])
    <div class="hq-body"><div class="hq-body__image" aria-hidden="true"></div>
    <section class="contact-rebuild-section">
        <div class="public-container contact-rebuild-shell">
            <div class="contact-rebuild-form"><div data-contact-wizard>@include('public.partials.contact-initial')</div><noscript><p class="notice-box">{{ $contact['copy']['noscript'] }}</p></noscript></div>
            <aside class="contact-rebuild-aside" aria-label="{{ $contact['copy']['aside_aria'] }}">
                <h2>{{ $contact['copy']['aside_title'] }}</h2>
                <div class="contact-rebuild-methods">
                    @foreach ($contact['methods'] as $method)
                        @php
                            // 連絡先は管理画面のサイト設定から。未入力の口はリンクにしない。
                            $methodHref = match ($method['key']) {
                                'store' => ($method['available'] ?? false) ? $publicRoute('public.company').'#access' : null,
                                'line' => $contact['line_url'] ?? null,
                                'phone' => ($siteSettings['phone'] ?? '') === '' ? null : 'tel:'.preg_replace('/[^0-9+]/', '', $siteSettings['phone']),
                                default => null,
                            };
                            $methodBody = '<span aria-hidden="true">'.view('public.partials.home-dev-icon', ['name' => $methodIcons[$method['key']]])->render().'</span>'
                                .'<span><strong>'.e($method['title']).'</strong><small>'.e($method['description']).'</small>'
                                .($method['detail'] === '' ? '' : '<small>'.e($method['detail']).'</small>')
                                .'</span>';
                            $lineStaticQrEnabled = $method['key'] === 'line'
                                && ($siteSettings['line_enabled'] ?? false) === true
                                && ($siteSettings['line_url'] ?? '') !== ''
                                && ($siteSettings['line_qr_url'] ?? '') !== '';

                            if ($lineStaticQrEnabled) {
                                $methodBody .= '<span class="contact-rebuild-line-qr">'
                                    .'<img src="'.e($siteSettings['line_qr_url']).'" alt="'.e($site['ui']['line_modal_qr_alt']).'" width="96" height="96">'
                                    .'</span>';
                            }
                        @endphp
                        @if ($method['key'] === 'line')
                            @include('public.partials.line-action', [
                                'lineClass' => 'contact-rebuild-line-action',
                                'lineDisabledClass' => 'is-disabled contact-rebuild-line-action',
                                'lineBody' => $methodBody,
                            ])
                        @elseif ($methodHref !== null)
                            <a href="{{ $methodHref }}" @if ($method['key'] === 'line') target="_blank" rel="noopener" @endif>{!! $methodBody !!}</a>
                        @else
                            <button type="button" disabled @if($method['key'] === 'line') aria-label="{{ $site['ui']['line_unavailable_aria'] }}" @endif>{!! $methodBody !!}</button>
                        @endif
                    @endforeach
                </div>
                <section class="contact-rebuild-precheck" aria-labelledby="contact-precheck-title">
                    <h2 id="contact-precheck-title">{{ $contact['copy']['precheck_title'] }}</h2>
                    <ul>@foreach ($contact['precheck'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                    <a href="{{ $locale === 'ja' ? route('public.ja.faq') : $publicRoute('public.items').'#items-faq-title' }}">{{ $contact['copy']['precheck_faq'] }}</a>
                </section>
            </aside>
        </div>
    </section>
    </div>
    </div>
    @if ($locale === 'ja' && is_array($privacy))
        <div class="privacy-modal" data-privacy-modal hidden>
            <button type="button" class="privacy-modal__backdrop" data-privacy-modal-close aria-label="{{ $privacy['modal']['close_aria'] }}"></button>
            <section class="privacy-modal__panel" role="dialog" aria-modal="true" aria-labelledby="privacy-modal-title">
                <header class="privacy-modal__header">
                    <div>@unless(($locale ?? '') === 'ja')<span>PRIVACY POLICY</span>@endunless<h2 id="privacy-modal-title">{{ $privacy['modal']['title'] }}</h2></div>
                    <button type="button" class="privacy-modal__close" data-privacy-modal-close data-privacy-modal-initial-focus aria-label="{{ $privacy['modal']['close_aria'] }}">×</button>
                </header>
                <div class="privacy-modal__body" data-privacy-modal-scroll tabindex="0">
                    @include('public.partials.privacy-content', ['privacyContext' => '-modal'])
                </div>
                <footer class="privacy-modal__footer">
                    <button type="button" class="button button--outline" data-privacy-modal-close>{{ $privacy['modal']['close'] }}</button>
                    <button type="button" class="button" data-privacy-modal-agree disabled aria-disabled="true">{{ $privacy['modal']['agree'] }}</button>
                </footer>
            </section>
        </div>
    @endif
@endsection
