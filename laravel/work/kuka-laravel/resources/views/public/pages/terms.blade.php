@extends('public.layouts.app')
@php
    $seo = $terms['seo'];
    $hero = $terms['hero'];
@endphp
@section('content')
    <section class="legal-hero" aria-labelledby="page-title">
        <div class="public-container legal-hero__inner">
            @include('public.partials.ja-eyebrow', ['eyebrowSource' => $hero['eyebrow'], 'eyebrowJa' => [], 'eyebrowClass' => 'eyebrow'])
            <h1 id="page-title">{{ $hero['title'] }}</h1>
            <p>{{ $hero['lead'] }}</p>
        </div>
    </section>
    <section class="privacy-page-section">
        <div class="public-container privacy-page-shell">
            @include('public.partials.legal-content', [
                'legalDocument' => $terms,
                'legalContext' => '-page',
                'legalIdPrefix' => 'terms',
            ])
        </div>
    </section>
@endsection
