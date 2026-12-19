@extends('public.layouts.app')
@php $seo = $site['seo']['news']; $hero = $news['copy']['hero']; @endphp
@section('content')
    <div class="hq-scene hq-scene--news">
    @include('public.partials.hero', ['hero' => array_replace($hero, ['image' => 'images/pages/news-background-hq-2x-20260917.webp', 'width' => 4164, 'height' => 6040])])
    <div class="hq-body"><div class="hq-body__image" aria-hidden="true"></div>
    <section class="news-rebuild-section"><div class="public-container"><div data-news-explorer>@include('public.partials.news-initial')</div>
        @if (count($news['items']) > 10)
            <noscript><div class="news-rebuild-list">
                @foreach (array_slice($news['items'], 10) as $newsArticle)
                    @php($newsCategoryLabel = collect($news['categories'])->firstWhere('code', $newsArticle['category_code'])['label'] ?? $newsArticle['category'])
                    <a class="news-rebuild-row" href="{{ $publicRoute('public.news.show', ['slug' => $newsArticle['slug']]) }}"><time datetime="{{ $newsArticle['date'] }}">{{ str_replace('-', '.', $newsArticle['date']) }}</time><span class="news-rebuild-row__category">{{ $newsCategoryLabel }}</span><span class="news-rebuild-row__title">{{ $newsArticle['title'] }}</span></a>
                @endforeach
            </div></noscript>
        @endif
    </div></section>
    </div>
    <div class="reference-consultation">@include('public.partials.cta', ['referenceCta' => true])</div>
    </div>
@endsection
