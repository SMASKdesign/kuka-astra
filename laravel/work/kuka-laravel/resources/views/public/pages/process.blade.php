@extends('public.layouts.app')
@php
    $seo = $site['seo']['process'];
    $hero = $process['copy']['hero'];
    $assuranceIcons = ['¥0' => 'payment', 'DAY' => 'clock', 'ID' => 'identity', 'LOCK' => 'shield', 'PRO' => 'expert'];
    $stepIcons = ['store', 'receipt', 'inspect', 'quote', 'identity', 'payment'];
@endphp

@section('content')
    <div class="hq-scene hq-scene--process">
    @include('public.partials.hero', ['hero' => array_replace($hero, ['image' => 'images/pages/process-background-hq-2x-20260917.webp', 'width' => 3832, 'height' => 6568])])
    <div class="hq-body"><div class="hq-body__image" aria-hidden="true"></div>

    <section class="process-rebuild-steps" aria-labelledby="process-steps-title">
        <div class="public-container">
            <header class="process-rebuild-heading"><span></span><h2 id="process-steps-title">{{ $process['copy']['steps_title'] }}</h2><span></span></header>
            <div class="process-rebuild-grid">
                @foreach ($process['steps'] as $step)
                    <article class="process-rebuild-step">
                        <span class="process-rebuild-step__number">{{ $step['number'] }}</span>
                        <span class="process-rebuild-step__icon" aria-hidden="true">@include('public.partials.home-dev-icon', ['name' => $stepIcons[$loop->index]])</span>
                        <h3>{{ $step['title'] }}</h3>
                        {{-- 実寸はデータ側に持たせる。引渡しAssetは 1448x1086（4:3）。 --}}
                        @include('public.partials.optimized-image', ['imagePath' => $step['image'], 'imageAlt' => $step['alt'], 'imageWidth' => $step['width'] ?? 1792, 'imageHeight' => $step['height'] ?? 1024, 'imageStep' => $step['number'], 'imageLazy' => true])
                        <p>{{ $step['description'] }}</p>
                        <div class="process-rebuild-step__point"><strong>{{ (($locale ?? '') === 'ja' && $process['copy']['point'] === 'POINT') ? 'ポイント' : $process['copy']['point'] }}</strong><span>{{ $step['point'] }}</span></div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="process-rebuild-information">
        <div class="public-container process-rebuild-information__grid">
            <article class="process-rebuild-panel" aria-labelledby="process-documents-title">
                <h2 id="process-documents-title">{{ $process['copy']['documents_title'] }}</h2>
                <p>{{ $process['copy']['documents_lead'] }}</p>
                <ul>@foreach ($process['documents'] as $document)<li><strong>{{ $document['title'] }}</strong><span>{{ $document['description'] }}</span></li>@endforeach</ul>
            </article>
            <article class="process-rebuild-panel process-rebuild-panel--notes" aria-labelledby="process-notes-title">
                <h2 id="process-notes-title">{{ $process['copy']['notes_title'] }}</h2>
                <ul>@foreach ($process['notes'] as $note)<li>{{ $note }}</li>@endforeach</ul>
                <span class="process-rebuild-panel__mark" aria-hidden="true">✓</span>
            </article>
        </div>
    </section>

    <section class="process-rebuild-unavailable" aria-labelledby="process-unavailable-title">
        <div class="public-container process-rebuild-unavailable__inner">
            <h2 id="process-unavailable-title"><span aria-hidden="true">×</span>{{ $process['copy']['unavailable_title'] }}</h2>
            <ul>@foreach ($process['unavailable'] as $entry)<li>{{ $entry }}</li>@endforeach</ul>
            <p>{{ $process['copy']['unavailable_note'] }}</p>
        </div>
    </section>
    </div>
    <div class="reference-consultation">@include('public.partials.cta', ['referenceCta' => true])</div>
    </div>
@endsection
