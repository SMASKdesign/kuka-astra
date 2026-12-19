@extends('public.layouts.app')
@php
    $notFound = $site['ui']['not_found'];
    $seo = ['title' => $notFound['title'], 'description' => $notFound['description']];
    $hero = ['image' => 'images/brand/fv-background-global.png'];
    $relatedNavigation = collect($site['navigation'])
        ->filter(fn (array $item): bool => in_array($item['page_key'], ['prices', 'items', 'contact'], true));
@endphp

@section('content')
    <section class="public-section public-section--soft" aria-labelledby="not-found-title">
        <div class="public-container">
            <div class="section-heading section-heading--left">
                <span class="eyebrow">404</span>
                <h1 id="not-found-title">{{ $notFound['title'] }}</h1>
                <p class="section-lead">{{ $notFound['description'] }}</p>
            </div>
            <nav class="page-hero__actions" aria-label="{{ $notFound['links_label'] }}">
                <a class="button button--gold" href="{{ $publicRoute('public.home') }}">{{ $notFound['home_action'] }}</a>
                @foreach ($relatedNavigation as $item)
                    <a class="button button--outline" href="{{ $item['href'] }}">{{ $item['label'] }}</a>
                @endforeach
            </nav>
        </div>
    </section>
@endsection
