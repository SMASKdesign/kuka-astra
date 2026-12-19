@php
    $footerNavigation = collect($site['navigation'])->keyBy('page_key');
    $footerHref = static function (?string $pageKey) use ($footerNavigation, $locale, $publicRoute): ?string {
        if ($pageKey === null) {
            return null;
        }

        if (in_array($pageKey, ['privacy', 'documents', 'terms'], true)) {
            // These legal/document pages currently have a Japanese canonical only.
            // Never generate locale routes that do not exist.
            return route('public.ja.'.$pageKey);
        }

        $item = $footerNavigation->get($pageKey);

        return is_array($item) && isset($item['href']) ? (string) $item['href'] : null;
    };
@endphp

<footer class="site-footer kuka-footer" data-public-footer>
    <h2 class="sr-only">{{ $site['ui']['footer_navigation'] }}</h2>
    <div class="public-container kuka-footer__main">
        <div class="kuka-footer__brand">
            <a class="kuka-footer__logo" href="{{ $publicRoute('public.home') }}" aria-label="{{ $site['brand']['name'] }} {{ $site['ui']['home'] }}">
                <span class="kuka-footer__logo-frame" aria-hidden="true">
                    <img src="{{ asset('images/brand/kuka-footer-logo.webp') }}" alt="" width="834" height="978" loading="lazy" decoding="async">
                </span>
            </a>
            <p class="kuka-footer__brand-copy">{{ $footer['brand']['description'] }}</p>
            <p class="kuka-footer__specialty">{{ $footer['brand']['specialty'] }}</p>
        </div>

        <div class="kuka-footer__information">
            <nav class="kuka-footer__navigation" aria-label="{{ $site['ui']['footer_navigation'] }}">
                @foreach ($footer['groups'] as $group)
                    @php($groupHref = $footerHref($group['page_key']))
                    {{-- ここは open のままにしておく。開いた状態が既定で、
                         600px 以下だけ footerAccordion.ts が open を外して畳む。
                         ※ open を外して CSS で開き直す方法は使えない。閉じた <details> の中身は
                            ::details-content の content-visibility:hidden で描画ごと止まるため、
                            子に display:grid を指定しても PC で中身が消える（2026-09-04 実際に起きた）。 --}}
                    <details class="kuka-footer-group" data-footer-group="{{ $group['key'] }}" open>
                        <summary>{{ $group['title'] }}</summary>
                        <div class="kuka-footer-group__links">
                            @foreach ($group['links'] as $link)
                                @php($linkHref = $link['enabled'] ? $footerHref($link['page_key']) : null)
                                @if ($linkHref !== null)
                                    <a href="{{ $linkHref }}">{{ $link['label'] }}</a>
                                @endif
                            @endforeach
                        </div>
                    </details>
                @endforeach
            </nav>

            <aside class="kuka-footer__contact" aria-labelledby="kuka-footer-contact-title">
                <h3 id="kuka-footer-contact-title">{{ $footer['contact']['title'] }}</h3>
                <p>{{ $footer['contact']['lead'] }}</p>
                <div class="kuka-footer__contact-links">
                    @foreach ($footer['contact']['links'] as $link)
                        @php($contactKind = $link['contact_kind'] ?? '')
                        @php($contactPriority = in_array($contactKind, ['line', 'store'], true) ? 'primary' : 'secondary')
                        @php($contactClass = 'kuka-footer__contact-primary kuka-footer__contact-primary--'.$contactPriority)
                        @php($contactHref = $contactKind === 'contact'
                            ? $publicRoute('public.contact')
                            : ($link['enabled'] ? ($link['href'] ?? $footerHref($link['page_key'])) : null))
                        <div class="kuka-footer__contact-entry" data-footer-contact-entry="{{ $contactKind }}">
                            @if ($contactKind === 'phone' && $contactHref !== null && filled($link['phone_display'] ?? null))
                                <button
                                    type="button"
                                    class="{{ $contactClass }} kuka-footer__contact-phone-trigger"
                                    data-footer-contact="phone"
                                    data-footer-phone-modal-trigger
                                    aria-haspopup="dialog"
                                    aria-controls="kuka-footer-phone-modal"
                                >{{ $link['label'] }}</button>
                                <a class="{{ $contactClass }} kuka-footer__contact-phone-mobile" href="{{ $contactHref }}" data-footer-contact="phone">{{ $link['label'] }}</a>
                                <dialog
                                    id="kuka-footer-phone-modal"
                                    class="kuka-footer-phone-modal"
                                    data-footer-phone-modal
                                    aria-labelledby="kuka-footer-phone-modal-title"
                                >
                                    <div class="kuka-footer-phone-modal__panel">
                                        <span class="kuka-footer-phone-modal__accent" aria-hidden="true"></span>
                                        <h2 id="kuka-footer-phone-modal-title">{{ $link['label'] }}</h2>
                                        <p class="kuka-footer-phone-modal__number">{{ $link['phone_display'] }}</p>
                                        <button type="button" class="kuka-footer-phone-modal__close" data-footer-phone-modal-close>{{ $site['ui']['line_modal_close'] }}</button>
                                    </div>
                                </dialog>
                            @elseif (($link['is_line'] ?? false) === true)
                                @include('public.partials.line-action', [
                                    'lineClass' => $contactClass,
                                    'lineDisabledClass' => 'kuka-footer__contact-disabled',
                                    'lineBody' => e($link['label']),
                                ])
                            @elseif ($contactHref !== null)
                                <a class="{{ $contactClass }}" href="{{ $contactHref }}" data-footer-contact="{{ $contactKind }}">{{ $link['label'] }}</a>
                            @else
                                <span class="{{ $contactClass }} kuka-footer__contact-disabled" role="link" aria-disabled="true" data-footer-contact="{{ $contactKind }}">{{ $link['label'] }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </aside>
        </div>
    </div>

    <div class="public-container kuka-footer__bottom">
        <div class="kuka-footer__meta">
            <span>{{ $footer['legal']['copyright'] }}</span>
        </div>
    </div>
</footer>
