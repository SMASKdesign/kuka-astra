@php
    $tickerItems = array_slice($news['items'], 0, 3);
    $tickerLabel = [
        'ja' => '最新のお知らせ',
        'en' => 'Latest news',
        'zh' => '最新消息',
        'ko' => '최신 소식',
    ][$locale] ?? 'Latest news';
@endphp
@if(count($tickerItems))
    <div class="home-news-ticker" data-news-ticker data-no-ja role="region" aria-label="{{ $tickerLabel }}">
        <div class="home-news-ticker__controls">
            <span>{{ $tickerLabel }}</span>
        </div>
        <div class="home-news-ticker__viewport">
            <div class="home-news-ticker__track">
                <ul class="home-news-ticker__group" data-ticker-original>
                    @foreach($tickerItems as $tickerArticle)
                        <li><a href="{{ $publicRoute('public.news.show', ['slug' => $tickerArticle['slug']]) }}"><time datetime="{{ $tickerArticle['date'] }}">{{ str_replace('-', '.', $tickerArticle['date']) }}</time><span>{{ $tickerArticle['title'] }}</span></a></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif
