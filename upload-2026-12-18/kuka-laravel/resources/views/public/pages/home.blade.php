@extends('public.layouts.app')

@php
    $seo = $site['seo']['home'];
    $home = $site['home'];
    $hero = $home['hero'];
    $heroImage = $hero['image'] === 'images/brand/fv-background-global.png'
        ? 'images/brand/fv-background-global.webp' : $hero['image'];
    $itemLookup = collect($items['categories'])->keyBy('id');
    $homeItems = collect($home['items']['cards'])->map(function (array $card) use ($itemLookup): ?array {
        $item = $itemLookup->get($card['item_id']);
        return $item === null ? null : [...$item, 'display_label' => $card['label']];
    })->filter()->values()->all();
    $featureImages = [
        'images/pages/home-reasons/01_reference_price.webp',
        'images/pages/home-reasons/02_careful_appraisal.webp',
        'images/pages/home-reasons/03_easy_consultation.webp',
        'images/pages/home-reasons/04_line_preconsultation.webp',
        'images/pages/home-reasons/05_cash_bank_transfer.webp',
    ];
    // 分類のidごとの写真。
    // 日本語は2026-09-03の6カード置換で新しいid（ingot など）に変わったが、
    // 英語・中国語・韓国語の買取品目ページは旧分類のまま（課題表 B-2 の意図したずれ）。
    // どちらの言語から引かれても写真が出るよう、新旧どちらのidも受けられるようにしておく。
    $itemImages = [
        // 新しいid（日本語）
        'ingot' => 'images/pages/home-items/home-item-01-ingot.webp',
        'coin-medal' => 'images/pages/home-items/home-item-02-coins.webp',
        'jewelry' => 'images/pages/home-items/home-item-03-jewelry.webp',
        'silver-precious-products' => 'images/pages/home-items/home-item-04-precious-products.webp',
        'broken-scrap' => 'images/pages/home-items/home-item-05-scrap.webp',
        // 旧id（英語・中国語・韓国語）
        'gold' => 'images/pages/home-items/home-item-01-ingot.webp',
        'coins' => 'images/pages/home-items/home-item-02-coins.webp',
        'tableware' => 'images/pages/home-items/home-item-04-precious-products.webp',
        'scrap' => 'images/pages/home-items/home-item-05-scrap.webp',
    ];
    $processIcons = ['consultation', 'reception', 'appraisal', 'quote', 'identity', 'payment'];
    $middleReasonIcons = ['market', 'appraisal', 'consultation', 'chat', 'payment'];
@endphp

@section('content')
    <div class="home-cloth-background">
    <section class="home-visual-hero" aria-labelledby="page-title" data-hero-stage>
        {{-- 2026-12-19 リデザイン: ファーストビューは店内の写真（金色の凹凸の壁・花の形の照明・相談テーブル）を全面に敷く。
             写真は店内の4枚を、ゆっくり寄りながら順に重ねて切り替える（CSSだけ。動きを控える設定では1枚目で止まる）。文言は変えていない。 --}}
        <div class="home-visual-hero__media">
            <img class="home-visual-hero__image astra-hero__bg" src="{{ asset('images/astra/fv-shop-1200.webp') }}" srcset="{{ asset('images/astra/fv-shop-800.webp') }} 800w, {{ asset('images/astra/fv-shop-1200.webp') }} 1200w, {{ asset('images/astra/fv-shop-2400.webp') }} 2400w" sizes="100vw" alt="" width="2400" height="1656" fetchpriority="high">
            <img class="astra-hero__bg astra-hero__slide" src="{{ asset('images/astra/fv-booth-1200.webp') }}" srcset="{{ asset('images/astra/fv-booth-800.webp') }} 800w, {{ asset('images/astra/fv-booth-1200.webp') }} 1200w, {{ asset('images/astra/fv-booth-2400.webp') }} 2400w" sizes="100vw" alt="" width="2400" height="1692" fetchpriority="low" decoding="async">
            <img class="astra-hero__bg astra-hero__slide" src="{{ asset('images/astra/fv-window-1200.webp') }}" srcset="{{ asset('images/astra/fv-window-800.webp') }} 800w, {{ asset('images/astra/fv-window-1200.webp') }} 1200w, {{ asset('images/astra/fv-window-2400.webp') }} 2400w" sizes="100vw" alt="" width="2400" height="1692" fetchpriority="low" decoding="async">
            <img class="astra-hero__bg astra-hero__slide" src="{{ asset('images/astra/fv-lounge-1200.webp') }}" srcset="{{ asset('images/astra/fv-lounge-800.webp') }} 800w, {{ asset('images/astra/fv-lounge-1200.webp') }} 1200w, {{ asset('images/astra/fv-lounge-2400.webp') }} 2400w" sizes="100vw" alt="" width="2400" height="1692" fetchpriority="low" decoding="async">
            <label class="astra-hero__pause"><input type="checkbox" class="astra-hero__pause-input"><span class="astra-hero__pause-text">写真の切り替えを止める</span></label>
        </div>
        <div class="home-visual-container home-visual-hero__inner">
            <div class="home-visual-hero__content">
                <p class="home-visual-hero__eyebrow">@include('public.partials.visual-copy', ['copy' => $hero['eyebrow']])</p>
                <h1 id="page-title">@include('public.partials.visual-copy', ['copy' => $hero['title']])</h1>
                {{-- 社名は新しい会社の認知が目的。H1 より弱く本文より強い階層で、独立して置く。
                     見出し要素にはしない（Hero 内の H1 は1つだけ／引渡し指示書 §4・§12）。
                     今回の指示は日本語のみのため、brand を持たない言語では出さない。 --}}
                @if (($hero['brand'] ?? '') !== '')
                    <p class="home-visual-hero__brand">{{ $hero['brand'] }}</p>
                @endif
                <p class="home-visual-hero__lead">@include('public.partials.visual-copy', ['copy' => $hero['lead']])</p>

                <div class="home-visual-hero__lower">
                <div class="home-visual-hero__trust" aria-label="{{ $site['ui']['state_label'] }}">
                    @foreach ($hero['assurances'] as $assurance)
                        @php
                            $assuranceDescription = ($assurance['dynamic_description'] ?? null) === 'prices.meta.updatedAt' && $prices['meta']['updatedAt'] !== ''
                                ? $prices['meta']['updatedAt']
                                : $assurance['description'];
                        @endphp
                        <div class="home-visual-trust-item">
                            <span class="home-visual-trust-item__icon">@include('public.partials.home-dev-icon', ['name' => $assurance['icon']])</span>
                            <span><strong>{{ $assurance['title'] }}</strong>@if($assuranceDescription !== '')<small>{{ $assuranceDescription }}</small>@endif</span>
                        </div>
                    @endforeach
                </div>

                <div class="home-visual-hero__actions">
                    @foreach ($hero['actions'] as $action)
                        @php
                            $actionHref = $actionUrls[$action['key']] ?? null;
                            $actionClass = $action['key'] === 'line' ? 'consultation-cta--line' : 'consultation-cta--primary';
                            $actionIcon = match ($action['key']) {
                                'contact' => 'contact',
                                'prices', 'prices-anchor' => 'chart',
                                default => 'line',
                            };
                            $actionBody = '<span class="consultation-cta__icon">'.view('public.partials.home-dev-icon', ['name' => $actionIcon])->render().'</span>'
                                .'<span class="home-visual-action__copy"><strong>'.e($action['label']).'</strong>'.($action['description'] !== '' ? '<small>'.e($action['description']).'</small>' : '').'</span>';
                        @endphp
                        @if ($action['key'] === 'line')
                            @include('public.partials.line-action', [
                                'lineClass' => 'button consultation-cta '.$actionClass,
                                'lineDisabledClass' => 'is-disabled',
                                'lineBody' => $actionBody,
                            ])
                        @elseif ($actionHref !== null)
                            <a class="button consultation-cta {{ $actionClass }}" href="{{ $actionHref }}">
                                <span class="consultation-cta__icon">@include('public.partials.home-dev-icon', ['name' => $actionIcon])</span>
                                <span class="home-visual-action__copy"><strong>{{ $action['label'] }}</strong>@if($action['description'] !== '')<small>{{ $action['description'] }}</small>@endif</span>
                            </a>
                        @else
                            <button type="button" class="button consultation-cta {{ $actionClass }} is-disabled" disabled aria-label="{{ $site['ui']['line_unavailable_aria'] }}">
                                <span class="consultation-cta__icon">@include('public.partials.home-dev-icon', ['name' => $actionIcon])</span>
                                <span class="home-visual-action__copy"><strong>{{ $action['label'] }}</strong>@if($action['description'] !== '')<small>{{ $action['description'] }}</small>@endif</span>
                            </button>
                        @endif
                    @endforeach
                </div>
                {{-- CTA の下に置く一文（代表支給・2026-09-04）。brand を持たない言語では出さない。 --}}
                @if (!empty($hero['note']['text']))
                    <p class="home-visual-hero__note">@include('public.partials.visual-copy', ['copy' => $hero['note']])</p>
                @endif
                </div>
            </div>
        </div>
        @if (!empty($news['items'][0]))
            @php $heroNews = $news['items'][0]; @endphp
            <div class="home-visual-container home-visual-hero__news-bar" aria-label="{{ $locale === 'ja' ? '最新のお知らせ' : $home['news']['title']['text'] }}">
                <div class="home-visual-hero__news-content">
                    <span class="home-visual-hero__news-label">{{ $locale === 'ja' ? '最新のお知らせ' : $home['news']['title']['text'] }}</span>
                    <time class="home-visual-hero__news-date" datetime="{{ $heroNews['date'] }}">{{ str_replace('-', '.', $heroNews['date']) }}</time>
                    <span class="home-visual-hero__news-category">{{ $heroNews['category'] }}</span>
                    <a class="home-visual-hero__news-title" href="{{ $publicRoute('public.news.show', ['slug' => $heroNews['slug']]) }}">{{ $heroNews['title'] }}</a>
                </div>
                <a class="home-visual-hero__news-all" href="{{ $publicRoute('public.news') }}">{{ $home['news']['link'] }}</a>
            </div>
        @elseif ($locale !== 'ja' && !empty($news['copy']['ja_only_notice']))
            <div class="home-visual-container home-visual-hero__news-bar" aria-label="{{ $home['news']['title']['text'] }}">
                <div class="home-visual-hero__news-content">
                    <span class="home-visual-hero__news-label">{{ $home['news']['title']['text'] }}</span>
                    <span class="home-visual-hero__news-title">{{ $news['copy']['ja_only_notice'] }}</span>
                </div>
                <a class="home-visual-hero__news-all" href="{{ $news['ja_news_url'] }}">{{ $news['copy']['ja_news_link'] }}</a>
            </div>
        @endif
    </section>

    <div id="home-middle" class="home-middle">
    {{-- Hero の主CTA「本日の買取参考価格を見る」の着地点（引渡し指示書 §9） --}}
    <section id="home-prices" class="home-visual-section home-visual-prices" aria-labelledby="home-prices-title">
        <div class="home-visual-container">
            <span class="astra-giant astra-giant--prices" aria-hidden="true">純金</span>
            <header class="home-visual-heading home-visual-heading--prices">
                @if($home['prices']['eyebrow'] !== '')<span class="home-visual-kicker">{{ $home['prices']['eyebrow'] }}</span>@endif
                <h2 id="home-prices-title">@include('public.partials.visual-copy', ['copy' => $home['prices']['title']])</h2>
            </header>
            <div class="home-visual-prices-subhead">
                @if ($prices['meta']['updatedAt'] !== '')
                    <p class="home-visual-updated">{{ $locale === 'ja' ? \Illuminate\Support\Carbon::parse($prices['meta']['updatedAt'])->format('Y年n月j日 H:i 更新') : $prices['copy']['updated'].'：'.$prices['meta']['updatedAt'] }}</p>
                @endif
                <div class="home-visual-prices-lead-row">
                    <p class="home-visual-prices-lead">{{ $home['prices']['lead']['text'] }}</p>
                    <a class="home-visual-outline-link home-section-cta" href="{{ $publicRoute('public.prices') }}">{{ $home['prices']['link'] }}</a>
                </div>
                {{-- 価格区分と用紙方向を選んで、相場情報ページの印刷ダイアログへ進む（2026-11-10）。
                     ?type= はページ側が元から受け取る。?print= は prices.blade.php 末尾のスクリプトが処理する。
                     JavaScript 無効時は選んだ区分の相場情報ページが開くだけになる。 --}}
                @php
                    $homePrintTypes = $prices['price_types'] ?? [];
                    $homePrintDefaultType = collect($homePrintTypes)->first(fn (array $type): bool => ($type['has_data'] ?? false) === true)['code'] ?? ($homePrintTypes[0]['code'] ?? '');
                @endphp
                <form class="home-prices-print" method="get" action="{{ $publicRoute('public.prices') }}">
                    @if (count($homePrintTypes) > 1)
                        <label class="home-prices-print__field">
                            <span>{{ $prices['copy']['type_group_label'] }}</span>
                            <select name="type">
                                @foreach ($homePrintTypes as $type)
                                    <option value="{{ $type['code'] }}"@if ($type['code'] === $homePrintDefaultType) selected @endif>{{ $type['label'] }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    <label class="home-prices-print__field">
                        <span>{{ $prices['copy']['actions']['orientation_label'] }}</span>
                        <select name="print">
                            <option value="portrait">{{ $prices['copy']['actions']['portrait'] }}</option>
                            <option value="landscape">{{ $prices['copy']['actions']['landscape'] }}</option>
                        </select>
                    </label>
                    <button type="submit" class="home-prices-print__button"><span aria-hidden="true">▣</span>{{ $prices['copy']['actions']['print'] }}</button>
                </form>
            </div>
            @php
                $homeMetalIcons = [
                    'GOLD' => 'images/icons/metal/Kuka_icon_Gold_Au_adjusted.webp',
                    'SILVER' => 'images/icons/metal/Kuka_icon_Silver_Ag_adjusted.webp',
                    'PLATINUM' => 'images/icons/metal/Kuka_icon_Platinum_Pt_adjusted.webp',
                    'PALLADIUM' => 'images/icons/metal/Kuka_icon_Palladium_Pd_adjusted.webp',
                ];
            @endphp
            <div class="home-visual-prices__layout">
                <div class="home-visual-price-grid" data-home-price-accordion>
                    @foreach ($prices['metals'] as $metal)
                        @php
                            $homeGrade = collect($metal['grades'])->where('is_active', true)->sortBy('sort_order')->first();
                            // 推移が無ければ代表価格の1点。未公開なら平らな線を引く。
                            $homeTrend = collect($metal['trend'])->values();
                            if ($homeTrend->isEmpty()) {
                                $homeTrend = collect($metal['representative'] === null ? [0, 0] : [$metal['representative'], $metal['representative']]);
                            }
                            $homeTrendMin = (float) $homeTrend->min();
                            $homeTrendRange = max(1, (float) $homeTrend->max() - $homeTrendMin);
                            $homeTrendLastIndex = max(1, $homeTrend->count() - 1);
                            $homeTrendPoints = $homeTrend->map(fn ($value, $index) => sprintf('%.2f,%.2f', ($index / $homeTrendLastIndex) * 100, 37 - ((((float) $value - $homeTrendMin) / $homeTrendRange) * 31)))->implode(' ');
                        @endphp
                        <article class="home-visual-price-card" style="--metal-accent: {{ $metal['accent'] }}" data-home-price-card data-open="false">
                            <button class="home-visual-price-card__toggle" type="button" aria-expanded="false" aria-controls="home-price-detail-{{ strtolower($metal['code']) }}">
                                <span class="home-visual-price-card__mark home-visual-price-card__mark--{{ strtolower($metal['code']) }}" aria-hidden="true"><img src="{{ asset($homeMetalIcons[$metal['code']]) }}" alt="" width="1254" height="1254" loading="lazy"></span>
                                <span class="home-visual-price-card__toggle-name"><strong>{{ $metal['name'] }}</strong><small>{{ $metal['englishName'] }}</small></span>
                                <span class="home-visual-price-card__toggle-price">{{ $metal['representative'] === null ? '—' : number_format($metal['representative']) }}<small>{{ $metal['unit'] }}</small></span>
                                <span class="home-visual-price-card__toggle-indicator" aria-hidden="true"></span>
                            </button>
                            <div class="home-visual-price-card__details" id="home-price-detail-{{ strtolower($metal['code']) }}">
                            <div class="home-visual-price-card__head">
                                <span class="home-visual-price-card__mark home-visual-price-card__mark--{{ strtolower($metal['code']) }}" aria-hidden="true"><img src="{{ asset($homeMetalIcons[$metal['code']]) }}" alt="" width="1254" height="1254" loading="lazy"></span>
                                <div class="home-visual-price-card__name"><h3>{{ $metal['name'] }}</h3><small>{{ $metal['englishName'] }}</small></div>
                            </div>
                            <p class="home-visual-price-card__grade">{{ ($metal['price_basis'] ?? '') === 'kuka_baseline' ? ($prices['copy']['cards']['baseline_label'] ?? 'KUKA') : ($homeGrade['display_name'] ?? '—') }}</p>
                            <p class="home-visual-price-card__value">{{ $metal['representative'] === null ? '—' : number_format($metal['representative']) }}<small>{{ $metal['unit'] }}</small></p>
                            @if ($metal['change'] !== null)
                                <p class="change {{ $metal['change'] >= 0 ? 'change--up' : 'change--down' }}">{{ $site['ui']['common']['change'] }} {{ $metal['change'] >= 0 ? '+' : '' }}{{ number_format($metal['change']) }}</p>
                            @else
                                <p class="change">{{ $site['ui']['common']['change'] }} —</p>
                            @endif
                            @include('public.partials.home-daily-trend', ['dailyTrend' => $homeDailyTrends[$metal['id']] ?? []])
                            <a class="home-price-link" href="{{ $publicRoute('public.prices') }}">{{ $home['prices']['card_link'] }}</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
            <div class="home-middle-price-footer"><p class="home-visual-price-note">@include('public.partials.visual-copy', ['copy' => $home['prices']['note']])</p></div>
        </div>
    </section>
    {{-- 2026-12-19: 価格と理由の間に置いていた飾りの写真（ネックレス・指輪・十字架）は「これいらない」で外した。 --}}

    <section class="home-visual-section home-visual-reasons" aria-labelledby="home-reason-title">
        <div class="home-visual-container">
            <span class="astra-giant astra-giant--reasons" aria-hidden="true">十八金</span>
            <header class="home-visual-heading">
                @if($home['reasons']['eyebrow'] !== '')<span class="home-visual-kicker">{{ $home['reasons']['eyebrow'] }}</span>@endif
                <h2 id="home-reason-title">@include('public.partials.visual-copy', ['copy' => $home['reasons']['title']])</h2>
            </header>
            <div class="home-visual-reason-grid">
                @foreach ($home['reasons']['items'] as $reason)
                    <article class="home-visual-reason-card">
                        <div class="home-visual-reason-card__copy">
                            <span class="home-visual-reason-card__icon" aria-hidden="true">@include('public.partials.home-middle-icon', ['name' => $middleReasonIcons[$loop->index]])</span>
                            <div><h3>{{ $reason['title'] }}</h3>
                            <p>@include('public.partials.visual-copy', ['copy' => $reason['description']])</p></div>
                        </div>
                        @if ($loop->index === 2)
                            <img src="{{ asset('images/astra/shop-booth-800.webp') }}" srcset="{{ asset('images/astra/shop-booth-800.webp') }} 800w, {{ asset('images/astra/shop-booth-1600.webp') }} 1600w" sizes="(max-width: 700px) 82vw, 290px" alt="{{ $site['photo_alts']['window'] }}" width="1600" height="1008" loading="lazy">
                        @else
                            <img src="{{ asset($featureImages[$loop->index]) }}" alt="" width="1448" height="1086" loading="lazy">
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="home-visual-section home-visual-process" aria-labelledby="home-process-title">
        <div class="home-visual-container">
            <header class="home-visual-heading">
                @if($home['process']['eyebrow'] !== '')<span class="home-visual-kicker">{{ $home['process']['eyebrow'] }}</span>@endif
                <h2 id="home-process-title">@include('public.partials.visual-copy', ['copy' => $home['process']['title']])</h2>
            </header>
            <div class="home-visual-process-grid">
                @foreach ($home['process']['steps'] as $step)
                    <article class="home-visual-process-card">
                        <span class="home-visual-process-card__plane" aria-hidden="true">
                            <span class="home-visual-process-card__surface">
                                <svg class="home-visual-process-card__bevel" viewBox="0 0 100 100" preserveAspectRatio="none" focusable="false">
                                    <g class="home-visual-process-card__bevel--chevron" fill="none">
                                        <path class="home-visual-process-card__edge-light" d="{{ $loop->first ? 'M0 100V0H82' : ($loop->last ? 'M18 50 0 0H100' : 'M18 50 0 0H82') }}" vector-effect="non-scaling-stroke"/>
                                        <path class="home-visual-process-card__edge-shade" d="{{ $loop->first ? 'm82 0 18 50-18 50H0' : ($loop->last ? 'M100 0v100H0l18-50' : 'm82 0 18 50-18 50H0l18-50') }}" vector-effect="non-scaling-stroke"/>
                                    </g>
                                    <g class="home-visual-process-card__bevel--rectangle" fill="none">
                                        <path class="home-visual-process-card__edge-light" d="M0 100V0h100" vector-effect="non-scaling-stroke"/>
                                        <path class="home-visual-process-card__edge-shade" d="M100 0v100H0" vector-effect="non-scaling-stroke"/>
                                    </g>
                                </svg>
                            </span>
                        </span>
                        <span class="home-visual-process-card__number">{{ $step['number'] }}</span>
                        <span class="home-visual-process-card__icon" aria-hidden="true">@include('public.partials.home-middle-icon', ['name' => $processIcons[$loop->index]])</span>
                        <h3>{{ $step['title'] }}</h3><p>@include('public.partials.visual-copy', ['copy' => $step['description']])</p>
                    </article>
                @endforeach
            </div>
            <p class="home-visual-section-link"><a class="home-section-cta" href="{{ $publicRoute('public.process') }}">{{ $home['process']['link'] }}</a></p>
        </div>
    </section>

    <section class="home-visual-section home-visual-items" aria-labelledby="home-items-title">
        <div class="home-visual-container home-visual-items__layout">
            <header class="home-visual-intro home-visual-intro--items">
                @if($home['items']['eyebrow'] !== '')<span class="home-visual-kicker">{{ $home['items']['eyebrow'] }}</span>@endif
                <h2 id="home-items-title">@include('public.partials.visual-copy', ['copy' => $home['items']['title']])</h2>
                <p>@include('public.partials.visual-copy', ['copy' => $home['items']['lead']])</p>
            </header>
            <div class="home-visual-item-grid">
                @foreach ($homeItems as $item)
                    <article class="home-visual-item-card">
                        @if ($item['id'] === 'jewelry')
                            <img src="{{ asset('images/pages/store-photos/necklace-macro-720.webp') }}" srcset="{{ asset('images/pages/store-photos/necklace-macro-360.webp') }} 360w, {{ asset('images/pages/store-photos/necklace-macro-720.webp') }} 720w" sizes="(max-width: 700px) 82vw, 260px" alt="{{ $site['photo_alts']['necklace'] }}" width="720" height="576" loading="lazy">
                        @else
                            <img src="{{ asset($itemImages[$item['id']]) }}" alt="" width="1672" height="941" loading="lazy">
                        @endif
                        <h3>{{ $item['display_label'] }}</h3>
                    </article>
                @endforeach
            </div>
            <p class="home-visual-section-link"><a class="home-section-cta" href="{{ $publicRoute('public.items') }}">{{ $home['items']['link'] }}</a></p>
        </div>
    </section>

    <section class="home-visual-section home-visual-information">
        <div class="home-visual-container home-visual-information__layout">
            <article class="home-visual-store">
                <div class="home-visual-store__copy">
                    @if($home['store']['eyebrow'] !== '')<span class="home-visual-kicker">{{ $home['store']['eyebrow'] }}</span>@endif
                    <h2>@include('public.partials.visual-copy', ['copy' => $home['store']['title']])</h2>
                    <p>@include('public.partials.visual-copy', ['copy' => $home['store']['lead']])</p>
                    @if (!empty($company['copy']['image_note']))
                        <small>{{ $company['copy']['image_note'] }}</small>
                    @endif
                    <a class="home-visual-outline-link" href="{{ $publicRoute('public.company') }}#access">{{ $home['store']['link'] }}</a>
                </div>
                <img src="{{ asset('images/astra/shop-wide-1600.webp') }}" srcset="{{ asset('images/astra/shop-wide-800.webp') }} 800w, {{ asset('images/astra/shop-wide-1600.webp') }} 1600w" sizes="(max-width: 900px) 92vw, 50vw" alt="{{ $site['photo_alts']['glass'] }}" width="1600" height="1080">
            </article>
            <article class="home-visual-news">
                <header>
                    <div>@if($home['news']['eyebrow'] !== '')<span class="home-visual-kicker">{{ $home['news']['eyebrow'] }}</span>@endif<h2>@include('public.partials.visual-copy', ['copy' => $home['news']['title']])</h2></div>
                    <a href="{{ $publicRoute('public.news') }}">{{ $home['news']['link'] }}</a>
                </header>
                <div class="home-visual-news__list">
                    @forelse (array_slice($news['items'], 0, 3) as $newsArticle)
                        <a href="{{ $publicRoute('public.news.show', ['slug' => $newsArticle['slug']]) }}"><time datetime="{{ $newsArticle['date'] }}">{{ str_replace('-', '.', $newsArticle['date']) }}</time><span>{{ $newsArticle['category'] }}</span><strong>{{ $newsArticle['title'] }}</strong></a>
                    @empty
                        <p class="home-visual-news__empty">
                            {{ $news['copy']['ja_only_notice'] ?? $news['copy']['result_empty'] }}
                            @if (!empty($news['ja_news_url']))<a class="text-link" href="{{ $news['ja_news_url'] }}">{{ $news['copy']['ja_news_link'] }}</a>@endif
                        </p>
                    @endforelse
                </div>
                @include('public.partials.home-news-ticker')
            </article>
        </div>
    </section>
    </div>
    </div>
@endsection
