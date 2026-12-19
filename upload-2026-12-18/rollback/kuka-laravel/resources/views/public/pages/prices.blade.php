@extends('public.layouts.app')
@php
    $seo = $site['seo']['prices'];
    $hero = $prices['copy']['hero'];
    $priceUpdatedAtDisplay = $prices['meta']['updatedAt'] === '' ? '' : ($locale === 'ja'
        ? \Illuminate\Support\Carbon::parse($prices['meta']['updatedAt'])->format('Y年n月j日 H:i 更新')
        : $prices['copy']['actions']['updated'].'：'.$prices['meta']['updatedAt']);
    $relatedRoutes = [
        'items' => 'public.items',
        'process' => 'public.process',
        'company' => 'public.company',
    ];
    $priceGradeMetalIcons = [
        'GOLD' => 'images/icons/metal/Kuka_icon_Gold_Au_adjusted.webp',
        'SILVER' => 'images/icons/metal/Kuka_icon_Silver_Ag_adjusted.webp',
        'PLATINUM' => 'images/icons/metal/Kuka_icon_Platinum_Pt_adjusted.webp',
        'PALLADIUM' => 'images/icons/metal/Kuka_icon_Palladium_Pd_adjusted.webp',
    ];
@endphp

@push('public-photo-styles')
    <link rel="stylesheet" href="{{ asset('css/store-photo-headers.css') }}?v=20261205" media="screen">
@endpush

@section('content')
    <div class="prices-print-sheet reference-scene reference-scene--prices">
    <section class="prices-intro" aria-labelledby="prices-title">
        <div class="public-container prices-intro__inner">
            <div class="prices-intro__copy" data-hero-content>
                <h1 id="prices-title">{{ $prices['copy']['hero']['title'] }}</h1>
                <p>{{ $prices['copy']['hero']['lead'] }}</p>
                @if ($priceUpdatedAtDisplay !== '')
                    <p class="prices-intro__updated prices-print-updated">{{ $priceUpdatedAtDisplay }}</p>
                @endif
                <img class="prices-print-logo" src="{{ asset('images/brand/kuka-logo.webp') }}" alt="{{ $site['brand']['name'] }}" width="384" height="256">
            </div>
            {{-- 実寸を渡して読み込み時のガタつきを防ぐ。データに無いページは従来どおり属性なし。 --}}
            <div class="prices-intro__media">@include('public.partials.optimized-image', ['imagePath' => 'images/pages/prices-background-hq-2x-20260917.webp', 'imageAlt' => $prices['copy']['hero']['alt'], 'imageWidth' => 4096, 'imageHeight' => 6144, 'imagePriority' => true])</div>

        </div>
    </section>

    <div class="prices-body-background reference-body">
    <div class="prices-body-background__image reference-body__image" aria-hidden="true"></div>
    <section id="prices-market" class="prices-market" aria-label="{{ $prices['copy']['cards']['group_label'] }}">
        <div class="public-container" data-price-explorer>
            <div class="prices-fallback">
                {{-- JavaScript無効時もリンクで区分を切り替え、未設定価格は表内に「—」を表示する。 --}}
                @php($fallbackType = collect($prices['price_types'] ?? [])->firstWhere('code', $prices['active_type'] ?? '')
                    ?? ($prices['price_types'][0] ?? null))
                <div class="prices-market-header">
                    @if (count($prices['price_types'] ?? []) > 1 && $fallbackType !== null)
                        <div class="prices-typeTabs" role="group" aria-label="{{ $prices['copy']['type_group_label'] }}">
                            @foreach ($prices['price_types'] as $type)
                                <a href="{{ $publicRoute('public.prices', ['type' => $type['code']]) }}#prices-market" class="prices-typeTab{{ $type['code'] === $fallbackType['code'] ? ' is-active' : '' }}"@if ($type['code'] === $fallbackType['code']) aria-current="page"@endif>{{ $type['label'] }}</a>
                            @endforeach
                        </div>
                    @endif
                    <p class="prices-intro__updated prices-updated-screen">{{ $priceUpdatedAtDisplay }}</p>
                    <div class="prices-market-actions">
                        <div class="prices-actions-island prices-actions-island--fallback">
                            <div class="prices-document-actions">
                                <button type="button" class="prices-document-button" onclick="window.print()"><span aria-hidden="true">▣</span>{{ $prices['copy']['actions']['print'] }}</button>
                            </div>
                        </div>
                    </div>
                </div>
                @if (count($prices['price_types'] ?? []) > 1 && $fallbackType !== null)
                    <p class="prices-type-description">{{ $fallbackType['description'] }}</p>
                @endif
                @php($fallbackMetals = $prices['price_categories'][$fallbackType['category'] ?? 'general'] ?? [])
                @include('public.partials.price-cards', ['cardMetals' => $fallbackMetals])
                <p class="prices-market-disclaimer">{{ $prices['meta']['disclaimer'] }}</p>
                <header class="prices-grade-heading"><h2>{{ $prices['copy']['table']['section_title'] }}</h2><p>{{ $prices['copy']['table']['section_lead'] }}</p></header>
                <div class="prices-grade-grid">
                    @foreach ($prices['price_categories'][$fallbackType['category'] ?? 'general'] ?? [] as $metal)
                        <section class="prices-grade-panel" aria-labelledby="prices-fallback-grade-{{ $metal['id'] }}">
                            <h2 id="prices-fallback-grade-{{ $metal['id'] }}"><span class="prices-grade-panel__metal-icon prices-grade-panel__metal-icon--{{ strtolower($metal['code']) }}" aria-hidden="true"><img src="{{ asset($priceGradeMetalIcons[$metal['code']]) }}" alt="" width="1254" height="1254"></span><span class="prices-grade-name">{{ $metal['name'] }} <small>{{ $metal['englishName'] }}</small></span><span class="prices-grade-print-name">{{ str_replace('{metal}', $metal['name'], $prices['copy']['table']['heading']) }}<small>({{ $metal['unit'] }})</small></span></h2>
                            <div class="prices-grade-table-wrap">
                                <table class="prices-grade-table">
                                    <caption class="sr-only">{{ str_replace('{metal}', $metal['name'], $prices['copy']['table']['caption']) }}</caption>
                                    {{-- 備考は全行が空で意味を持っていなかったため列ごと外した（2026-09-04 代表指示）。
                                         DB と管理画面の note は残してあるので、使うことになれば列を戻すだけでよい。 --}}
                                    <thead><tr><th scope="col">{{ $prices['copy']['table']['grade'] }}</th><th scope="col">{{ $prices['copy']['table']['reference_price'] }}</th><th scope="col" class="prices-col-change">{{ $prices['copy']['table']['change'] }}</th></tr></thead>
                                    <tbody>
                                        @foreach (collect($metal['grades'])->where('is_active', true)->sortBy('sort_order') as $grade)
                                            <tr><th scope="row">@if (($grade['custom_name'] ?? false) || strcasecmp($grade['display_name'], $grade['code']) === 0){{ $grade['display_name'] }}@else{{ $grade['code'] }}<small> ({{ $grade['display_name'] }})</small>@endif</th><td>{{ $grade['price'] === null ? $prices['copy']['table']['unavailable'] : number_format($grade['price']).$prices['copy']['table']['currency'] }}</td><td class="prices-col-change{{ $grade['previous_change'] === null ? '' : ($grade['previous_change'] < 0 ? ' is-negative' : ' is-positive') }}">{{ $grade['previous_change'] === null ? $prices['copy']['table']['unavailable'] : (($grade['previous_change'] >= 0 ? '+' : '').number_format($grade['previous_change'])) }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endforeach
                </div>
            </div>
        </div>
        <noscript><p class="public-container prices-noscript">{{ $prices['copy']['noscript'] }}</p></noscript>
    </section>

    <section class="prices-notes" aria-labelledby="prices-notes-title">
        <div class="public-container prices-notes__inner">
            <h2 id="prices-notes-title"><span aria-hidden="true">!</span>{{ $prices['copy']['notes']['title'] }}</h2>
            <ul>
                @foreach ($prices['notes'] as $note)<li>{{ $note }}</li>@endforeach
                @if ($locale === 'ja' && isset($prices['customs_guidance']))
                    <li class="prices-notes__customs">
                        <span>{{ $prices['customs_guidance']['text'] }}</span>
                        <a class="prices-notes__customs-link" href="{{ $prices['customs_guidance']['url'] }}" target="_blank" rel="noopener noreferrer">
                            {{ $prices['customs_guidance']['link_label'] }}
                            <span class="sr-only">（新しいタブでPDFを開きます）</span>
                        </a>
                    </li>
                @endif
            </ul>
            <p class="prices-print-generated" data-prices-print-date>{{ $prices['copy']['actions']['print_date'] }}：{{ now()->format('Y-m-d') }}</p>
        </div>
    </section>
    <section class="prices-related" aria-labelledby="prices-related-title">
        <div class="public-container">
            <h2 id="prices-related-title">{{ $prices['copy']['related']['title'] }}</h2>
            <div class="prices-related__grid">
                @foreach ($prices['copy']['related']['items'] as $item)
                    @php($relatedImage = in_array($item['image'], ['images/pages/hero-company.png', 'images/pages/hero-items.png', 'images/pages/hero-process.png', 'images/pages/hero-contact.png'], true) ? str_replace('.png', '-card.webp', $item['image']) : $item['image'])
                    <a class="prices-related-card" href="{{ $publicRoute($relatedRoutes[$item['route']]) }}">
                        <img src="{{ asset($relatedImage) }}" alt="{{ $item['alt'] }}" loading="lazy">
                        <span><strong>{{ $item['title'] }}</strong><small>{{ $item['description'] }}</small></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    <div class="reference-consultation">@include('public.partials.cta', ['referenceCta' => true])</div>
    </div>
    </div>
    {{-- トップページの印刷ツールバーから ?print=portrait|landscape 付きで来たときだけ、
         読み込み後に用紙方向を合わせて印刷ダイアログを開く（価格区分は ?type= でサーバー側が選ぶ）。
         ページ内の用紙方向セレクトと印刷ボタンを操作するのと同じ処理を通す。2026-11-10 --}}
    <script nonce="{{ Vite::cspNonce() }}">
        (function () {
            var params = new URLSearchParams(location.search);
            var orientation = params.get('print');
            if (orientation !== 'portrait' && orientation !== 'landscape') return;
            // 再読み込みや「戻る」で何度も開かないよう、印を先に外す（選んだ区分は残す）。
            params.delete('print');
            var rest = params.toString();
            history.replaceState(null, '', location.pathname + (rest === '' ? '' : '?' + rest) + location.hash);
            function openPrint() {
                var tries = 0;
                (function step() {
                    var island = document.querySelector('.prices-actions-island:not(.prices-actions-island--fallback)');
                    var select = island && island.querySelector('.prices-print-orientation select');
                    var button = island && island.querySelector('.prices-document-button');
                    if (select && button) {
                        if (select.value !== orientation) {
                            select.value = orientation;
                            select.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        if (document.body.dataset.pricesPrintOrientation === orientation) { button.click(); return; }
                    }
                    if (++tries > 40) { window.print(); return; }
                    setTimeout(step, 100);
                })();
            }
            if (document.readyState === 'complete') { openPrint(); } else { window.addEventListener('load', openPrint); }
        })();
    </script>
@endsection
