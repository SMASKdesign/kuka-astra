@extends('public.layouts.app')
@php
    $articleDescription = trim((string) $article['excerpt']);
    if ($articleDescription === '') {
        $articleDescription = \Illuminate\Support\Str::limit(
            \Illuminate\Support\Str::squish(strip_tags(implode(' ', $article['body']))),
            160,
            '',
        );
    }
    $seo = ['title' => $article['title'].'｜KUKA', 'description' => $articleDescription];
    $hero = [...$news['copy']['hero'], 'eyebrow' => $news['copy']['detail_eyebrow'], 'title' => $article['title'], 'lead' => $article['excerpt']];
    $articleCategory = collect($news['categories'])->firstWhere('code', $article['category_code'])['label'] ?? $article['category'];
@endphp
@section('content')
    @if($isNewsPreview ?? false)<p class="translation-review-banner" role="status">管理画面プレビュー（公開状態には影響しません）</p>@endif
    @include('public.partials.hero')
    <article class="news-detail-rebuild"><div class="public-container news-detail-rebuild__inner"><div class="news-detail-rebuild__meta"><time datetime="{{ $article['date'] }}">{{ str_replace('-', '.', $article['date']) }}</time><span>{{ $articleCategory }}</span>@if($article['important'])<span class="news-rebuild-row__important">{{ $site['ui']['common']['important'] }}</span>@endif</div><div class="news-detail-rebuild__body">@foreach ($article['body'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach</div><p><a class="text-link" href="{{ $publicRoute('public.news') }}">{{ $news['copy']['back'] }}</a></p></div></article>
@endsection
