@extends('public.layouts.app')
@php
    $seo = $site['seo']['company'];
    $hero = $company['copy']['hero'];
    $assuranceIcons = ['CLEAR' => 'visibility', 'SHOP' => 'store', 'PAY' => 'payment', 'LOCK' => 'shield', 'PRO' => 'expert'];
    $licenseIcons = ['PERMIT' => 'certificate', 'GROUP' => 'team', 'LAW' => 'scales'];
@endphp

@section('content')
    <div class="hq-scene hq-scene--company">
    @include('public.partials.hero', ['hero' => array_replace($hero, ['image' => 'images/pages/company-background-hq-2x-20260917.webp', 'width' => 4096, 'height' => 6144])])
    <div class="hq-body"><div class="hq-body__image" aria-hidden="true"></div>

    <section class="company-about" aria-labelledby="company-about-title">
        <div class="public-container company-about__inner">
            <header class="company-about__head">
                @if (($company['about']['eyebrow'] ?? '') !== '')
                    <span class="eyebrow">{{ $company['about']['eyebrow'] }}</span>
                @endif
                <h2 id="company-about-title">{{ $company['about']['title'] }}</h2>
                <p class="company-about__lead">{{ $company['about']['lead'] }}</p>
            </header>
            <div class="company-about__body">
                @foreach ($company['about']['paragraphs'] as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
        </div>
    </section>

    <section class="company-rebuild-overview" aria-labelledby="company-profile-title">
        <div class="public-container company-rebuild-overview__grid">
            <article>
                <header class="company-rebuild-title"><h2 id="company-profile-title">{{ $company['copy']['profile_title'] }}</h2><span></span></header>
                <dl class="company-rebuild-profile">
                    @foreach ($company['profile'] as $row)<div><dt>{{ $row['label'] }}</dt><dd>{{ $row['value'] }}</dd></div>@endforeach
                </dl>
                @if (! $company['meta']['has_data'] && ($company['meta']['notice'] ?? '') !== '')
                    <p class="company-rebuild-notice company-rebuild-notice--after">{{ $company['meta']['notice'] }}</p>
                @endif
            </article>
            @if (($company['store']['address'] ?? '') !== '')
            <article id="access">
                <header class="company-rebuild-title"><h2>{{ $company['copy']['access_title'] }}</h2><span></span></header>
                <p>{{ $company['copy']['nearby_stations'] }}</p>
                <div class="company-rebuild-access__media">
                    <iframe class="company-rebuild-map" src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d3240.318485185588!2d139.7619742!3d35.6937795!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x60188db752a72a7d%3A0x535149dccd8800c!2zS3VrYSBQcmVjaW91cyBNZXRhbHMgSmFwYW4g5qCq5byP5Lya56S-!5e0!3m2!1sja!2sjp!4v1794888497735!5m2!1sja!2sjp" title="{{ $company['copy']['map_title'] }}: {{ $company['store']['address'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen style="grid-column: 1 / -1; width: 100%; display: block; aspect-ratio: 16 / 9; padding: 0; border: 0; border-radius: 4px;"></iframe>
                </div>
            </article>
            @endif
        </div>
    </section>

    @if (count($company['features']) > 0)
    <section class="company-rebuild-store" aria-labelledby="company-store-title">
        <div class="public-container">
            <header class="company-rebuild-title"><h2 id="company-store-title">{{ $company['copy']['features_title'] }}</h2><span></span></header>
            @if (!empty($company['copy']['image_note']))
                <p><small>{{ $company['copy']['image_note'] }}</small></p>
            @endif
            <div class="company-rebuild-store__grid">
                @foreach ($company['features'] as $feature)
                    <article>@include('public.partials.optimized-image', ['imagePath' => $feature['image'], 'imageAlt' => $feature['alt'], 'imageLazy' => true])<div><h3>{{ $feature['title'] }}</h3><p>{{ $feature['description'] }}</p></div></article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    @if (count($company['licenses']) > 0)
    <section class="company-rebuild-licenses" aria-labelledby="company-licenses-title">
        <div class="public-container">
            <header class="company-rebuild-title"><h2 id="company-licenses-title">{{ $company['copy']['licenses_title'] }}</h2><span></span></header>
            <p class="company-rebuild-notice">{{ $company['copy']['licenses_lead'] }}</p>
            <div class="company-rebuild-licenses__grid">
                @foreach ($company['licenses'] as $license)
                    <article><span aria-hidden="true">@include('public.partials.home-dev-icon', ['name' => $licenseIcons[$license['mark']]])</span><div><h3>{{ $license['label'] }}</h3><p>{{ $license['value'] }}</p></div></article>
                @endforeach
            </div>
        </div>
    </section>
    @endif
    </div>
    <div class="reference-consultation">@include('public.partials.cta', ['referenceCta' => true])</div>
    </div>
@endsection
