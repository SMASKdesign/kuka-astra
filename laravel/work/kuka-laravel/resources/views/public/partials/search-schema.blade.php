{{-- 公開済みの見出し・導線・記事だけを使用。Previewと404に公開URLを作らない。 --}}
@if ($pageKey === 'home' && $locale === 'ja' && $canonical !== '')
    @php
        $websiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $origin.'/#website',
            'url' => $origin.'/',
            'name' => $site['brand']['name'],
            'alternateName' => ['KUKA', 'クカ'],
        ];
    @endphp
    <script type="application/ld+json" data-public-seo="website">{!! json_encode($websiteSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif
@if ($canonical !== '' && !($isNewsPreview ?? false) && $pageKey !== 'home')
    @php
        $schemaJsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        // Request hostやqueryではなく、既存canonicalと同じorigin・locale routeを使用。
        $schemaRoute = fn (string $name): string => config('public_site.canonical_origin').(parse_url($publicRoute($name), PHP_URL_PATH) ?: '/');
        $pageName = trim((string) ($hero['title'] ?? preg_split('/[|｜]/u', $seo['title'])[0]));
        $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => $site['ui']['home'], 'item' => $schemaRoute('public.home')]];
        if ($pageKey === 'news_show') {
            $crumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => $news['copy']['hero']['title'], 'item' => $schemaRoute('public.news')];
        }
        $crumbs[] = ['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => $pageName, 'item' => $canonical];
        $breadcrumbSchema = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $crumbs];
    @endphp
    <script type="application/ld+json" data-public-seo="breadcrumb">{!! json_encode($breadcrumbSchema, $schemaJsonFlags) !!}</script>
    @if ($pageKey === 'news_show' && isset($article))
        @php
            // 管理上のupdated_atを記事改訂日とみなさず、画面に出る公開日だけを使用。
            // 個人の著者や記事写真は管理されていないため、推測して補わない。
            $articleSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'NewsArticle',
                '@id' => $canonical.'#article',
                'url' => $canonical,
                'mainEntityOfPage' => $canonical,
                'headline' => $article['title'],
                'description' => $seo['description'],
                'inLanguage' => config("public_site.locales.{$locale}.html_lang"),
                'articleBody' => implode("\n\n", $article['body']),
            ];
            if (!empty($article['date'])) {
                $articleSchema['datePublished'] = $article['date'];
            }
            if ($organizationName !== '') {
                $articleSchema['publisher'] = ['@id' => $origin.'/#organization'];
            }
        @endphp
        <script type="application/ld+json" data-public-seo="article">{!! json_encode($articleSchema, $schemaJsonFlags) !!}</script>
    @endif
@endif
