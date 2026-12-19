@php
    $newsCopy = $news['copy'];
    $newsCalendar = $news['calendar'];
    $newsCategories = collect($news['categories'])->keyBy('code');
    $newsCells = array_fill(0, $newsCalendar['firstWeekday'], null);
    for ($day = 1; $day <= $newsCalendar['daysInMonth']; $day++) $newsCells[] = $day;
    while (count($newsCells) % 7 !== 0) $newsCells[] = null;
    $newsNotes = array_merge($newsCalendar['closedNotes'], $newsCalendar['specialNotes']);
    $newsPages = max((int) ceil(count($news['items']) / 10), 2);
@endphp
{{-- Match the initial React layout so its arrival cannot move the calendar background. --}}
<div class="news-rebuild-layout">
    <section aria-labelledby="news-list-title">
        <h2 id="news-list-title" class="news-rebuild-list-title">{{ $newsCopy['list_title'] }}</h2>
        <div class="news-rebuild-filters" aria-label="{{ $newsCopy['filters_label'] }}">
            <button type="button" aria-pressed="true" disabled>{{ $newsCopy['all_category'] }}</button>
            @foreach ($news['categories'] as $newsCategory)
                <button type="button" aria-pressed="false" disabled>{{ $newsCategory['label'] }}</button>
            @endforeach
        </div>
        <div class="news-rebuild-list">
            @forelse (array_slice($news['items'], 0, 10) as $newsArticle)
                <a class="news-rebuild-row" href="{{ $publicRoute('public.news.show', ['slug' => $newsArticle['slug']]) }}">
                    <time datetime="{{ $newsArticle['date'] }}">{{ str_replace('-', '.', $newsArticle['date']) }}</time>
                    <span class="news-rebuild-row__category is-{{ $newsArticle['category_code'] }}">{{ $newsCategories->get($newsArticle['category_code'])['label'] ?? $newsArticle['category'] }}</span>
                    <span class="news-rebuild-row__title">{{ $newsArticle['title'] }}@if($newsArticle['important'])<span class="news-rebuild-row__important">{{ $newsCopy['important'] }}</span>@endif</span>
                </a>
            @empty
                <p class="notice-box">
                    {{ $newsCopy['ja_only_notice'] ?? $newsCopy['result_empty'] }}
                    @if (!empty($news['ja_news_url']))<a class="text-link" href="{{ $news['ja_news_url'] }}">{{ $newsCopy['ja_news_link'] }}</a>@endif
                </p>
            @endforelse
        </div>
        <nav class="news-rebuild-pagination" aria-label="{{ $newsCopy['pagination'] }}">
            @for ($newsPage = 1; $newsPage <= $newsPages; $newsPage++)
                <button type="button" @class(['is-current' => $newsPage === 1]) aria-label="{{ str_replace('{page}', (string) $newsPage, $newsCopy['page_label']) }}" @if($newsPage === 1) aria-current="page" @endif disabled>{{ $newsPage }}</button>
            @endfor
        </nav>
    </section>
    <aside class="news-rebuild-sidebar">
        <section class="news-rebuild-calendar" aria-labelledby="calendar-title">
            <h2 id="calendar-title">{{ $newsCopy['calendar_title'] }}</h2><h3>{{ $newsCalendar['month'] }}</h3>
            <div class="calendar-grid" role="table" aria-label="{{ str_replace('{month}', $newsCalendar['month'], $newsCopy['calendar_aria']) }}">
                <div role="row">@foreach ($newsCalendar['weekdays'] as $weekday)<strong role="columnheader">{{ $weekday }}</strong>@endforeach</div>
                @foreach (array_chunk($newsCells, 7) as $week)
                    <div role="row">
                        @foreach ($week as $day)
                            @php($dayClosed = $day !== null && in_array($day, $newsCalendar['closedDates'], true))
                            <span role="cell" @class(['calendar-muted' => $day === null, 'is-closed' => $dayClosed]) @if($dayClosed) aria-label="{{ $day }} {{ $newsCopy['calendar_closed'] }}" @endif>{{ $day }}</span>
                        @endforeach
                    </div>
                @endforeach
            </div>
            @if (! $newsCalendar['isConfigured'])
                <p class="muted">{{ $newsCopy['calendar_unconfigured'] }}</p>
            @else
                @if ($newsCalendar['notice'] !== '')<p class="muted">{{ $newsCalendar['notice'] }}</p>@endif
                @if (count($newsNotes) > 0)
                    <ul class="calendar-notes">@foreach ($newsNotes as $line)<li>{{ $line }}</li>@endforeach</ul>
                @else
                    <p class="muted">{{ $newsCopy['calendar_empty'] }}</p>
                @endif
            @endif
        </section>
        <section class="news-rebuild-side-card"><h2>{{ $newsCopy['market_title'] }}</h2><p>{{ $newsCopy['market_text'] }}</p><a href="{{ $publicRoute('public.prices') }}">{{ $newsCopy['market_link'] }}</a></section>
        <nav class="news-rebuild-related" aria-label="{{ $newsCopy['related_title'] }}"><h2>{{ $newsCopy['related_title'] }}</h2>@foreach ($news['related'] as $related)<a href="{{ $publicRoute('public.'.$related['key']) }}">{{ $related['label'] }}</a>@endforeach</nav>
    </aside>
</div>
