@php
    $headerCurrentLanguage = collect($languageOptions)->firstWhere('is_current', true);
    $activeNavigationPageKey = $pageKey === 'news_show' ? 'news' : $pageKey;
@endphp

<header class="site-header" data-public-header>
    <div class="public-container site-header__inner">
        <a class="site-brand home-top-brand" href="{{ $publicRoute('public.home') }}" aria-label="{{ $site['brand']['name'] }} {{ $site['ui']['home'] }}">
            <span class="home-top-brand__image-frame" aria-hidden="true">
                {{-- 暗い地に載せるため、紺を生成りにしたロゴを使う（金はそのまま）。 --}}
                <img src="{{ asset('images/astra/logo-light.webp') }}" alt="" width="560" height="226">
            </span>
        </a>
        <nav class="desktop-nav" aria-label="{{ $site['ui']['main_navigation'] }}">
            @foreach ($site['navigation'] as $item)
                <a href="{{ $item['href'] }}" data-page-key="{{ $item['page_key'] }}" @if($activeNavigationPageKey === $item['page_key']) aria-current="page" @endif class="{{ $item['page_key'] === 'contact' ? 'nav-contact' : '' }}">{{ $item['header_label'] ?? $item['label'] }}</a>
            @endforeach
        </nav>
        {{-- 言語切替。config/public_site.php の language_switch で出し分ける（2026-09-05 代表指示で非表示）。
             隠すのは入口だけで、/en/ などのページと hreflang はそのまま残る。 --}}
        @if (config('public_site.language_switch') && count($languageOptions) > 1)
        <details class="header-language">
            <summary>{{ ($headerCurrentLanguage['locale'] ?? $locale) === 'zh' ? '中文' : ($headerCurrentLanguage['label'] ?? $site['locale']['label']) }}</summary>
            <nav class="language-nav" aria-label="{{ $site['ui']['language_navigation'] }}">
                @foreach (collect($languageOptions)->sortBy(fn ($language) => array_search($language['locale'], ['ja', 'en', 'zh', 'ko'], true)) as $language)
                    @if ($language['available'])
                        <a data-language-option="{{ $language['locale'] }}" data-available="true" href="{{ $language['href'] }}" hreflang="{{ config("public_site.locales.{$language['locale']}.html_lang") }}" lang="{{ config("public_site.locales.{$language['locale']}.html_lang") }}" @if($language['is_current']) aria-current="page" @endif>
                            {{ $language['locale'] === 'zh' ? '中文' : $language['label'] }}
                        </a>
                    @else
                        <span data-language-option="{{ $language['locale'] }}" data-available="false" aria-disabled="true" title="{{ $site['ui']['translation_unavailable'] }}">{{ $language['locale'] === 'zh' ? '中文' : $language['label'] }}<small>{{ $site['ui']['translation_unavailable'] }}</small></span>
                    @endif
                @endforeach
            </nav>
        </details>
        @endif
        <div class="mobile-nav-island" data-mobile-nav-root></div>
    </div>
</header>
