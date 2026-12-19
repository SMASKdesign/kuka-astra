@extends('public.layouts.app')
@php
    $seo = $site['seo']['items'];
    $hero = $items['copy']['hero'];
    $assuranceIcons = ['¥0' => 'gift', 'UP' => 'chart', 'DAY' => 'clock', 'MIX' => 'scrap'];
    $categoryIcons = ['gold' => 'ingot', 'coins' => 'coin', 'jewelry' => 'jewelry', 'silver' => 'tableware', 'platinum' => 'jewelry', 'palladium' => 'jewelry', 'scrap' => 'scrap', 'tableware' => 'scrap'];
    $bottomIcons = ['¥0' => 'gift', 'DAY' => 'clock', 'INFO' => 'visibility', 'LOCK' => 'shield'];
@endphp

@section('content')
    <div class="reference-scene reference-scene--items">
    @include('public.partials.hero', ['hero' => array_replace($hero, ['image' => 'images/pages/items-background-hq-2x-20260917.webp', 'width' => 3668, 'height' => 6864])])
    <div class="reference-body">
    <div class="reference-body__image" aria-hidden="true"></div>

    <section class="items-rebuild-categories" aria-labelledby="items-category-title">
        <div class="public-container">
            <header class="items-rebuild-heading">
                <span aria-hidden="true"></span>
                <h2 id="items-category-title">{{ $items['copy']['categories_title'] }}</h2>
                <span aria-hidden="true"></span>
                <p>{{ $items['copy']['categories_lead'] }}</p>
            </header>
            <div class="items-rebuild-grid">
                @foreach ($items['categories'] as $item)
                    <article class="items-rebuild-card">
                        {{-- 実寸はデータ側に持たせる。引渡しAssetは 1448x1086（4:3）。 --}}
                        @include('public.partials.optimized-image', ['imagePath' => $item['image'], 'imageAlt' => $item['alt'], 'imageWidth' => $item['width'] ?? 1792, 'imageHeight' => $item['height'] ?? 1024, 'imageLazy' => true, 'imageCard' => true, 'imageContain' => $item['contain_image'] ?? false])
                        <div class="items-rebuild-card__body">
                            <h3><span aria-hidden="true">@include('public.partials.home-dev-icon', ['name' => $item['icon'] ?? $categoryIcons[$item['id']] ?? 'ingot'])</span>{{ $item['name'] }}</h3>
                            <p>{{ $item['description'] }}</p>
                            <strong class="items-rebuild-card__note">{{ $item['note'] }}</strong>
                            @if ($item['id'] === 'jewelry')
                                <p><a class="text-link" href="{{ $publicRoute('public.contact') }}">{{ $site['ui']['contact'] }}</a></p>
                            @endif
                            {{-- 「詳細を見る」は置かない。1対1で対応する既存Routeが無く、
                                 空href・#・仮URLを残すことは引渡し指示書で禁じられているため。 --}}
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="items-rebuild-unavailable" aria-labelledby="items-unavailable-title">
        <div class="public-container items-rebuild-unavailable__inner">
            <h2 id="items-unavailable-title"><span aria-hidden="true">×</span>{{ $items['copy']['unavailable_title'] }}</h2>
            <div>
                <ul>@foreach ($items['unavailable'] as $entry)<li>{{ $entry }}</li>@endforeach</ul>
                <p>{{ $items['copy']['review_title'] }}：{{ implode('、', $items['needsReview']) }}</p>
            </div>
        </div>
    </section>

    <section class="items-rebuild-faq" aria-labelledby="items-faq-title">
        <div class="public-container items-rebuild-faq__grid">
            <div>
                <h2 id="items-faq-title">{{ $items['copy']['faq_title'] }}</h2>
                <div class="items-rebuild-faq__list">
                    @foreach ($items['faq'] as $faq)
                        <details>
                            <summary><span>Q.</span>{{ $faq['question'] }}</summary>
                            <p>{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
                @if ($locale === 'ja' && count($items['faq']) > 0)
                    <a class="items-rebuild-faq__all" href="{{ route('public.ja.faq') }}">よくあるご質問をすべて見る</a>
                @endif
            </div>
            <section class="items-rebuild-bottom" aria-labelledby="items-bottom-title">
                <div class="public-container">
                    <h2 id="items-bottom-title">{{ $items['copy']['bottom_title'] }}</h2>
                    <div class="items-rebuild-bottom__grid">
                        @foreach ($items['bottomAssurances'] as $assurance)
                            <p><span aria-hidden="true">@include('public.partials.home-dev-icon', ['name' => $bottomIcons[$assurance['mark']]])</span><strong>{{ $assurance['title'] }}</strong><small>{{ $assurance['description'] }}</small></p>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>
    </section>
    <div class="reference-consultation">@include('public.partials.cta', ['referenceCta' => true])</div>
    </div>
    </div>
@endsection
