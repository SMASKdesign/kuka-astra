<!DOCTYPE html>
<html lang="{{ config("public_site.locales.{$locale}.html_lang") }}">
<head>
    <meta charset="utf-8">
    @if (request()->getHost() === 'kukagold.co.jp' && request()->routeIs('public.*') && $pageKey !== 'error_404')
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-WL0D1ERBJ7"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){window.dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', 'G-WL0D1ERBJ7');
        </script>
    @endif
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/brand/favicon-16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    <meta name="robots" content="{{ $robots }}">
    <meta name="description" content="{{ $seo['description'] }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="{{ config("public_site.locales.{$locale}.og_locale") }}">
    <meta property="og:site_name" content="{{ $site['brand']['name'] }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    @if ($canonical !== '')
        <meta property="og:url" content="{{ $canonical }}">
    @endif
    {{-- 全PublicページのSNS共有画像は正式な共通Brand OGPへ統一する。 --}}
    @php
        $ogImageUrl = config('public_site.canonical_origin').'/'.ltrim(config('public_site.og_image_fallback'), '/');
    @endphp
    <meta property="og:image" content="{{ $ogImageUrl }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo['title'] }}">
    <meta name="twitter:description" content="{{ $seo['description'] }}">
    <meta name="twitter:image" content="{{ $ogImageUrl }}">
    @if ($canonical !== '')
        <link rel="canonical" href="{{ $canonical }}">
    @endif
    @foreach ($hreflangAlternates as $alternate)
        <link rel="alternate" hreflang="{{ $alternate['hreflang'] }}" href="{{ $alternate['href'] }}">
    @endforeach
    <title>{{ $seo['title'] }}</title>
    @php
        // 店舗の構造化データ。会社名・住所・電話は管理画面の値だけを使い、未入力の項目は出さない。
        // 会社名と住所は固有名詞なので、英中韓のページにも同じ内容を出す。
        $origin = config('public_site.canonical_origin');
        $organizationSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            '@id' => $origin.'/#organization',
            'url' => $origin,
            'logo' => $origin.'/images/brand/kuka-logo.webp',
            'image' => $ogImageUrl,
            'knowsAbout' => ['金', '銀', 'プラチナ', 'パラジウム', '貴金属買取'],
        ];
        $organizationName = trim((string) ($siteSettings['company_name'] ?? ''));
        $organizationAddress = trim((string) ($siteSettings['address'] ?? ''));
        $organizationPhone = trim((string) ($siteSettings['phone'] ?? ''));
        if ($organizationName !== '') {
            $organizationSchema['name'] = $organizationName;
            $organizationSchema['legalName'] = $organizationName;
        }
        if ($organizationPhone !== '') {
            $organizationSchema['telephone'] = $organizationPhone;
        }
        // 営業時間は管理画面の自由入力。「10:00 - 18:00」と「土日祝日」のような形のときだけ曜日ごとの時間に直す。
        // 読み取れない書き方のときは出さない（間違った営業時間を検索エンジンに渡さないため）。
        // 祝日の休みはここでは表せないので、Googleビジネスプロフィールの特別営業時間で扱う。
        $businessHours = trim((string) ($siteSettings['business_hours'] ?? ''));
        $holidayText = trim((string) ($siteSettings['holiday'] ?? ''));
        if (
            preg_match('/^(\d{1,2}):(\d{2})\s*[-－–〜～~]\s*(\d{1,2}):(\d{2})$/u', $businessHours, $hourParts) === 1
            && $holidayText !== ''
        ) {
            $closedText = preg_replace('/祝日?|曜日?|[・、,\s]/u', '', $holidayText);
            if (preg_match('/^[月火水木金土日]*$/u', (string) $closedText) === 1) {
                $weekdays = ['月' => 'Monday', '火' => 'Tuesday', '水' => 'Wednesday', '木' => 'Thursday', '金' => 'Friday', '土' => 'Saturday', '日' => 'Sunday'];
                $openDays = array_values(array_diff_key($weekdays, array_flip(mb_str_split((string) $closedText))));
                if ($openDays !== []) {
                    $organizationSchema['openingHoursSpecification'] = [[
                        '@type' => 'OpeningHoursSpecification',
                        'dayOfWeek' => $openDays,
                        'opens' => sprintf('%02d:%s', (int) $hourParts[1], $hourParts[2]),
                        'closes' => sprintf('%02d:%s', (int) $hourParts[3], $hourParts[4]),
                    ]];
                }
            }
        }
        if ($organizationAddress !== '') {
            // 「〒101-0054 東京都千代田区神田錦町1丁目14-13」を郵便番号・都道府県・市区・番地に分ける。
            // 形が合わないときは、従来どおり住所全体を streetAddress に入れる。
            $postalAddress = ['@type' => 'PostalAddress', 'streetAddress' => $organizationAddress, 'addressCountry' => 'JP'];
            if (preg_match('/^〒?\s*(\d{3}-\d{4})\s*(東京都|北海道|京都府|大阪府|.{2,3}県)(.+?[市区町村])(.+)$/u', $organizationAddress, $addressParts) === 1) {
                $postalAddress = [
                    '@type' => 'PostalAddress',
                    'postalCode' => $addressParts[1],
                    'addressRegion' => $addressParts[2],
                    'addressLocality' => $addressParts[3],
                    'streetAddress' => trim($addressParts[4]),
                    'addressCountry' => 'JP',
                ];
            }
            $organizationSchema['address'] = $postalAddress;
            $organizationSchema['hasMap'] = 'https://www.google.com/maps?q='.rawurlencode($organizationAddress);
            $storeGeo = config('public_site.store_geo');
            if (is_array($storeGeo) && isset($storeGeo['latitude'], $storeGeo['longitude'])) {
                $organizationSchema['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => $storeGeo['latitude'], 'longitude' => $storeGeo['longitude']];
            }
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($organizationSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @if ($locale === 'ja')
        @php
            $visibleFaqs = $pageKey === 'items'
                ? collect($items['faq'] ?? [])
                : ($pageKey === 'faq' ? collect($publicFaqs ?? [])->flatten(1) : collect());
        @endphp
        @if ($visibleFaqs->isNotEmpty())
            @php
                $faqSchema = [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $visibleFaqs->map(fn (array $faq): array => [
                        '@type' => 'Question',
                        'name' => $faq['question'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                    ])->values()->all(),
                ];
            @endphp
            <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
        @endif
    @endif
    @include('public.partials.search-schema')
    {{-- フッター背景は近づいてから読む（footerBackground.ts）。読めなかった場合も load の3秒後に表示する。 --}}
    {{-- インラインスクリプトには SetSecurityHeaders が発行した CSP の nonce を付ける。 --}}
    <script nonce="{{ Vite::cspNonce() }}">document.documentElement.setAttribute('data-footer-bg-deferred', '');addEventListener('load', function () { setTimeout(function () { document.documentElement.classList.add('is-footer-bg-ready'); }, 3000); });</script>
    <script nonce="{{ Vite::cspNonce() }}">window.__KUKA_PUBLIC_PAGE__ = {{ Illuminate\Support\Js::from($publicPayload) }};</script>
    @if (in_array($pageKey, ['prices', 'items', 'process', 'company', 'news', 'contact'], true))
        <script nonce="{{ Vite::cspNonce() }}">if (!matchMedia('(prefers-reduced-motion: reduce)').matches) { document.documentElement.setAttribute('data-hero-motion', 'pending'); setTimeout(function () { document.documentElement.removeAttribute('data-hero-motion'); }, 1500); }</script>
    @endif
    {{-- 2026-12 リデザイン（kuka-astra）: 画面の見た目は css/kuka-astra.css が受け持つ。
         ビルド済みの旧 CSS は印刷だけに使う（相場情報の A4 縦／横の印刷結果を今と同じに保つため）。
         JS はビルド済みのものをそのまま読む。 --}}
    @php(\Illuminate\Support\Facades\Vite::useStyleTagAttributes(['media' => 'print']))
    @viteReactRefresh
    @vite('resources/js/public.tsx')
    @vite('resources/js/public/phoneModal.ts')
    <link rel="stylesheet" href="{{ asset('fonts/astra/fonts.css') }}?v=20261218">
    <link rel="stylesheet" href="{{ asset('css/kuka-astra.css') }}?v=20261218">
    @stack('public-photo-styles')
</head>
<body data-page="{{ $pageKey === 'news_show' ? 'news-detail' : $pageKey }}" data-locale="{{ $locale }}">
    <a class="skip-link" href="#main-content">{{ $site['ui']['skip_link'] }}</a>
    @if ($site['meta']['review_banner'] !== '')
        <p class="translation-review-banner" role="status">{{ $site['meta']['review_banner'] }}</p>
    @endif
    @if (! config('public_site.indexing') && ($site['meta']['notice'] ?? '') !== '')
        {{-- 公開前の断り書き。PUBLIC_SITE_INDEXING=true にすると消える。 --}}
        <p class="dev-notice" role="note">{{ $site['meta']['notice'] }}</p>
    @endif
    @include('public.partials.header')

    <main id="main-content" class="page-main" tabindex="-1">
        @yield('content')
    </main>

    <div class="cta-footer-scene">
        @yield('pre-footer')
        @unless (in_array($pageKey, ['prices', 'items', 'process', 'company', 'news', 'contact', 'privacy', 'terms', 'documents', 'error_404'], true))
            @include('public.partials.cta')
        @endunless

        @include('public.partials.footer')
    </div>

    <nav class="sp-fixed-cta" aria-label="{{ $site['ui']['mobile_fixed_navigation'] }}">
        <a class="sp-fixed-cta__item" href="{{ $publicRoute('public.prices') }}" @if($pageKey === 'prices') aria-current="page" @endif><span>{{ $site['ui']['mobile_fixed_prices'] }}</span></a>
        @include('public.partials.line-action', [
            'lineClass' => 'sp-fixed-cta__item sp-fixed-cta__item--line',
            'lineDisabledClass' => 'is-disabled',
            'lineBody' => '<span>'.e($site['ui']['mobile_fixed_line']).'</span>',
        ])
        <a class="sp-fixed-cta__item" href="{{ $publicRoute('public.contact') }}" @if($pageKey === 'contact') aria-current="page" @endif><span>{{ $site['ui']['contact'] }}</span></a>
    </nav>

    @if (($siteSettings['line_enabled'] ?? false) === true && ($siteSettings['line_url'] ?? '') !== '' && ($siteSettings['line_qr_url'] ?? '') !== '')
        <div class="line-contact-modal" data-line-modal hidden>
            <button type="button" class="line-contact-modal__backdrop" data-line-modal-close aria-label="{{ $site['ui']['line_modal_close'] }}"></button>
            <section class="line-contact-modal__panel" role="dialog" aria-modal="true" aria-labelledby="line-contact-modal-title">
                <h2 id="line-contact-modal-title">{{ $site['ui']['line_modal_title'] }}</h2>
                <p>{{ $site['ui']['line_modal_lead'] }}</p>
                <img src="{{ $siteSettings['line_qr_url'] }}" alt="{{ $site['ui']['line_modal_qr_alt'] }}" width="320" height="320">
                <button type="button" class="button button--outline" data-line-modal-close>{{ $site['ui']['line_modal_close'] }}</button>
            </section>
        </div>
    @endif
</body>
</html>
