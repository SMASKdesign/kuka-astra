<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use App\Models\Document;
use App\Services\InquiryMailDispatcher;
use App\Support\PublicSite\Feeds\NoticeFeed;
use App\Support\PublicSite\Feeds\HomeDailyPriceFeed;
use App\Support\PublicSite\Feeds\FaqFeed;
use App\Support\PublicSite\PublicContentComposer;
use App\Support\PublicSite\PublicFixtureRepository;
use App\Support\PublicSite\PublicPublicationPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

final class PublicSiteController extends Controller
{
    /** @var array<string, array<int, string>> */
    private const PAGE_FIXTURES = [
        'home' => ['site', 'footer', 'prices', 'items', 'process', 'company', 'news', 'contact'],
        'prices' => ['site', 'footer', 'prices', 'items', 'process', 'company', 'news', 'contact'],
        'items' => ['site', 'footer', 'prices', 'items', 'process', 'company', 'news', 'contact'],
        'process' => ['site', 'footer', 'prices', 'items', 'process', 'company', 'news', 'contact'],
        'company' => ['site', 'footer', 'prices', 'items', 'process', 'company', 'news', 'contact'],
        'news' => ['site', 'footer', 'prices', 'items', 'process', 'company', 'news', 'contact'],
        'news_show' => ['site', 'footer', 'prices', 'items', 'process', 'company', 'news', 'contact'],
        'contact' => ['site', 'footer', 'prices', 'items', 'process', 'company', 'news', 'contact'],
        'privacy' => ['site', 'footer', 'prices', 'items', 'process', 'company', 'news', 'contact'],
        'terms' => ['site', 'footer', 'prices', 'items', 'process', 'company', 'news', 'contact', 'terms'],
        'documents' => ['site', 'footer', 'prices', 'items', 'process', 'company', 'news', 'contact'],
        'faq' => ['site', 'footer', 'prices', 'items', 'process', 'company', 'news', 'contact'],
    ];

    public function __construct(
        private readonly PublicFixtureRepository $fixtures,
        private readonly PublicPublicationPolicy $publication,
        private readonly PublicContentComposer $composer,
        private readonly NoticeFeed $notices,
        private readonly HomeDailyPriceFeed $homeDailyPrices,
        private readonly InquiryMailDispatcher $inquiryMailer,
        private readonly FaqFeed $faqs,
    ) {}

    public function home(Request $request, string $locale): View { return $this->render($request, $locale, 'home', 'public.pages.home'); }
    public function prices(Request $request, string $locale): View { return $this->render($request, $locale, 'prices', 'public.pages.prices'); }
    public function items(Request $request, string $locale): View { return $this->render($request, $locale, 'items', 'public.pages.items'); }
    public function process(Request $request, string $locale): View { return $this->render($request, $locale, 'process', 'public.pages.process'); }
    public function company(Request $request, string $locale): View { return $this->render($request, $locale, 'company', 'public.pages.company'); }
    public function news(Request $request, string $locale): View { return $this->render($request, $locale, 'news', 'public.pages.news'); }
    public function contact(Request $request, string $locale): View { return $this->render($request, $locale, 'contact', 'public.pages.contact'); }
    public function privacy(Request $request, string $locale): View { return $this->render($request, $locale, 'privacy', 'public.pages.privacy'); }
    public function terms(Request $request, string $locale): View { return $this->render($request, $locale, 'terms', 'public.pages.terms'); }
    public function documents(Request $request, string $locale): View { return $this->render($request, $locale, 'documents', 'public.pages.documents'); }
    public function faq(Request $request, string $locale): View { return $this->render($request, $locale, 'faq', 'public.pages.faq'); }

    public function sitemap(): Response
    {
        $pageRoutes = collect(config('public_site.page_routes', []))
            ->except(['news_show', 'documents']);

        $fixedUrls = collect(PublicFixtureRepository::LOCALES)
            ->flatMap(fn (string $locale) => $pageRoutes
                ->filter(fn (string $routeName, string $pageKey): bool =>
                    $this->publication->isPublicationCandidate($locale, $pageKey)
                )
                ->map(fn (string $routeName): string => $this->sitemapUrl($routeName, $locale))
                ->values()
            );

        $newsUrls = $this->notices->sitemapItems()
            ->filter(fn (array $article): bool =>
                $this->publication->isPublicationCandidate('ja', 'news_show', $article)
            )
            ->map(fn (array $article): string => $this->sitemapUrl(
                'public.news.show',
                'ja',
                ['slug' => (string) $article['slug']],
            ));

        $locations = $fixedUrls
            ->when(
                $this->publication->isPublicationCandidate('ja', 'documents'),
                fn ($urls) => $urls->push($this->sitemapUrl('public.documents', 'ja')),
            )
            ->merge($newsUrls)
            ->unique()
            ->values();

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($locations as $location) {
            $escaped = htmlspecialchars((string) $location, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $xml .= "  <url><loc>{$escaped}</loc></url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function notFound(Request $request): Response
    {
        abort_unless($this->isPublicNotFoundRequest($request), 404);

        $firstSegment = explode('/', trim($request->path(), '/'))[0] ?? '';
        $locale = in_array($firstSegment, ['en', 'zh', 'ko'], true) ? $firstSegment : 'ja';
        $data = $this->composer->compose($this->fixtures->many($locale, self::PAGE_FIXTURES['home']));
        $data['site']['navigation'] = $this->resolvedNavigation($locale, 'error_404', $data['site']['navigation']);
        $languageOptions = $this->languageOptions($locale, 'home', null);

        $publicPayload = [
            'locale' => $locale,
            'htmlLang' => config("public_site.locales.{$locale}.html_lang"),
            'pageKey' => 'error_404',
            'site' => $data['site'],
            'prices' => $data['prices'],
            'news' => $data['news'],
            'contact' => $data['contact'],
            'contactSendingEnabled' => false,
            'languageOptions' => $languageOptions,
            'showLanguageSwitch' => (bool) config('public_site.language_switch'),
            'urls' => [
                'contact' => $this->publicRoute('public.contact', $locale),
                'contactConfirm' => $this->publicRoute('public.contact.confirm', $locale),
                'contactComplete' => $this->publicRoute('public.contact.complete', $locale),
                'news' => $this->publicRoute('public.news', $locale),
                'inquiry' => route('api.v1.public.inquiries'),
            ],
        ];

        return response()->view('errors.public-404', [
            ...$data,
            'siteSettings' => $this->composer->settings(),
            'locale' => $locale,
            'pageKey' => 'error_404',
            'canonical' => '',
            'robots' => 'noindex, follow',
            'languageOptions' => $languageOptions,
            'hreflangAlternates' => [],
            'publicPayload' => $publicPayload,
            'publicRoute' => fn (string $name, array $parameters = []): string => $this->publicRoute($name, $locale, $parameters),
        ], 404);
    }

    public function redirectLegacyJapanese(Request $request, string $target = ''): RedirectResponse
    {
        $targetPath = $target === '' ? '/' : '/'.$target;
        $query = $request->getQueryString();

        return redirect($query === null || $query === '' ? $targetPath : $targetPath.'?'.$query, 301);
    }

    public function redirectLegacyJapaneseNews(Request $request, string $slug): RedirectResponse
    {
        $targetPath = '/news/'.$slug;
        $query = $request->getQueryString();

        return redirect($query === null || $query === '' ? $targetPath : $targetPath.'?'.$query, 301);
    }

    public function newsShow(Request $request): View
    {
        $locale = (string) $request->route('locale');
        abort_unless($locale === 'ja', 404);

        $slug = (string) $request->route('slug');
        $article = $this->notices->findBySlug($slug);
        abort_unless($article, 404);

        return $this->render($request, $locale, 'news_show', 'public.pages.news-show', $article);
    }

    public function newsPreview(Request $request, Notice $notice): View
    {
        return $this->render(
            $request,
            'ja',
            'news_show',
            'public.pages.news-show',
            $this->notices->previewItem($notice),
            true,
        );
    }

    public function contactStep(string $locale): RedirectResponse
    {
        return redirect($this->publicRoute('public.contact', $locale));
    }

    /**
     * @param  array<string, mixed>|null  $article
     */
    private function render(
        Request $request,
        string $locale,
        string $pageKey,
        string $view,
        ?array $article = null,
        bool $isPreview = false,
    ): View
    {
        abort_unless($this->fixtures->hasLocale($locale), 404);

        // JSON は文言（翻訳）だけ。価格・お知らせ・会社情報・営業日は管理画面の内容で上書きする。
        $data = $this->composer->compose($this->fixtures->many($locale, self::PAGE_FIXTURES[$pageKey]));
        if ($locale !== 'ja') {
            // Dynamic notices are managed in Japanese only. Foreign-language shells
            // must not silently present the Japanese record as translated content.
            $data['news']['items'] = [];
            $data['news']['categories'] = [];
            $data['news']['meta']['has_data'] = false;
            $data['news']['ja_news_url'] = route('legacy.ja.news');
        }
        $data['privacy'] = $locale === 'ja' ? $this->fixtures->get('ja', 'privacy') : null;
        $data['publicDocuments'] = $pageKey === 'documents' ? $this->publicDocuments() : [];
        $data['publicFaqs'] = [];
        if ($locale === 'ja' && $pageKey === 'items') {
            // The managed FAQ master is Japanese-only. Translated Items pages keep
            // their locale fixture content and never fall back to the Japanese DB.
            $data['items']['faq'] = $this->faqs->assigned('items', 5)->all();
        }
        if ($locale === 'ja' && $pageKey === 'faq') {
            $data['publicFaqs'] = $this->faqs->published()->groupBy('category_label')->all();
        }
        if ($pageKey === 'prices') {
            $priceTypes = $data['prices']['price_types'];
            $typeCodes = array_column($priceTypes, 'code');
            $requestedType = $request->query('type');
            $firstAvailableType = collect($priceTypes)->first(
                static fn (array $type): bool => ($type['has_data'] ?? false) === true,
            );
            $defaultType = $firstAvailableType['code'] ?? ($typeCodes[0] ?? '');
            $data['prices']['active_type'] = is_string($requestedType) && in_array($requestedType, $typeCodes, true)
                ? $requestedType
                : $defaultType;
        }
        $data['site']['navigation'] = $this->resolvedNavigation($locale, $pageKey, $data['site']['navigation']);

        $routeName = (string) config("public_site.page_routes.{$pageKey}");
        $canonicalParameters = [];
        if ($pageKey === 'news_show') {
            $canonicalParameters['slug'] = $article['slug'];
        }

        $canonical = $isPreview ? '' : $this->canonicalUrl($routeName, $locale, $canonicalParameters);
        $status = $isPreview ? 'preview' : $this->publication->status($locale, $pageKey, $article);
        $robots = $isPreview || ! $this->publication->isIndexable($status) ? 'noindex, nofollow' : 'index, follow';
        $request->attributes->set('public_robots', $robots);

        $languages = $isPreview || in_array($pageKey, ['privacy', 'terms', 'documents', 'faq'], true) ? [] : $this->languageOptions($locale, $pageKey, $article);
        $alternates = $isPreview ? [] : $this->hreflangAlternates($pageKey, $article, $languages, $canonical);

        $payloadSite = $data['site'];
        if ($pageKey === 'home') {
            $payloadSite['ui']['utility_primary'] = $data['site']['home']['utility']['text'];
            $payloadSite['ui']['cta'] = [
                'eyebrow' => $data['site']['home']['final_cta']['eyebrow'],
                'title' => $data['site']['home']['final_cta']['title']['text'],
                'lead' => $data['site']['home']['final_cta']['lead']['text'],
                'contact' => collect($data['site']['home']['final_cta']['actions'])->firstWhere('key', 'contact')['label'] ?? '',
                'process' => $data['site']['home']['process']['link'],
            ];
        }

        $dailyTrends = in_array($pageKey, ['home', 'prices'], true) ? $this->homeDailyPrices->payload() : [];
        if ($pageKey === 'prices') {
            $data['prices']['daily_trends'] = $dailyTrends;
        }

        $payload = [
            'locale' => $locale,
            'htmlLang' => config("public_site.locales.{$locale}.html_lang"),
            'pageKey' => $pageKey,
            'site' => $payloadSite,
            'prices' => $data['prices'],
            'news' => $data['news'],
            'contact' => $data['contact'],
            'contactSendingEnabled' => $this->inquiryMailer->isContactSendingReady()
                && $this->publication->isPublished($this->publication->status($locale, 'contact')),
            'languageOptions' => $languages,
            // 言語切替を画面に出すか（config/public_site.php・2026-09-05 代表指示で非表示）
            'showLanguageSwitch' => (bool) config('public_site.language_switch') && count($languages) > 1,
            'urls' => [
                'contact' => $this->publicRoute('public.contact', $locale),
                'contactConfirm' => $this->publicRoute('public.contact.confirm', $locale),
                'contactComplete' => $this->publicRoute('public.contact.complete', $locale),
                'news' => $this->publicRoute('public.news', $locale),
                'inquiry' => route('api.v1.public.inquiries'),
            ],
        ];

        $settings = $this->composer->settings();
        $actionUrls = [
            'contact' => $this->publicRoute('public.contact', $locale),
            'prices' => $this->publicRoute('public.prices', $locale),
            'items' => $this->publicRoute('public.items', $locale),
            'process' => $this->publicRoute('public.process', $locale),
            'line' => ($settings['line_enabled'] ?? false) === true
                && ($settings['line_url'] ?? '') !== ''
                && ($settings['line_qr_url'] ?? '') !== ''
                    ? $settings['line_url'] : null,
            // トップの主CTA。相場情報ページではなく、同じページ内の価格セクションへ送る
            // （引渡し指示書 v0.1_r02 §9）。トップにいるときは素のアンカーにして、
            // ページを読み込み直さずその場でスクロールさせる。
            'prices-anchor' => ($pageKey === 'home' ? '' : $this->publicRoute('public.home', $locale)).'#home-prices',
        ];

        return view($view, [
            ...$data,
            // 管理画面のサイト設定。電話番号などを直接置きたい箇所で使う。
            'siteSettings' => $settings,
            'locale' => $locale,
            'pageKey' => $pageKey,
            'article' => $article,
            'isNewsPreview' => $isPreview,
            'canonical' => $canonical,
            'robots' => $robots,
            'languageOptions' => $languages,
            'hreflangAlternates' => $alternates,
            'publicPayload' => $payload,
            'actionUrls' => $actionUrls,
            'homeDailyTrends' => $dailyTrends,
            'publicRoute' => fn (string $name, array $parameters = []): string => $this->publicRoute($name, $locale, $parameters),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $navigation
     * @return array<int, array<string, mixed>>
     */
    private function resolvedNavigation(string $locale, string $pageKey, array $navigation): array
    {
        return collect($navigation)->map(function (array $item) use ($locale, $pageKey): array {
            $itemPageKey = (string) $item['page_key'];
            $headerLabel = (string) ($item['home_label'] ?? $item['label']);
            $label = $pageKey === 'home' ? $headerLabel : (string) $item['label'];

            return [
                ...$item,
                'label' => $label,
                'header_label' => $headerLabel,
                'href' => $this->publicRoute((string) config("public_site.page_routes.{$itemPageKey}"), $locale),
            ];
        })->all();
    }

    /**
     * @param  array<string, mixed>|null  $article
     * @return array<int, array<string, mixed>>
     */
    private function languageOptions(string $currentLocale, string $pageKey, ?array $article): array
    {
        return collect(PublicFixtureRepository::LOCALES)->map(function (string $targetLocale) use ($currentLocale, $pageKey, $article): array {
            $targetSite = $this->fixtures->get($targetLocale, 'site');
            $href = null;

            if ($pageKey === 'news_show') {
                // Dynamic notices currently have a Japanese source only.
                if ($targetLocale === 'ja' && $article !== null) {
                    $href = $this->publicRoute('public.news.show', $targetLocale, ['slug' => (string) $article['slug']]);
                }
            } else {
                $href = $this->publicRoute((string) config("public_site.page_routes.{$pageKey}"), $targetLocale);
            }

            $available = $href !== null
                && $this->publication->isPublicationCandidate($targetLocale, $pageKey, $article);

            return [
                'locale' => $targetLocale,
                'label' => $targetSite['locale']['label'],
                'short_label' => $targetSite['locale']['short_label'],
                'review_label' => $targetSite['locale']['review_label'],
                'is_review' => $targetSite['publication']['translation_status'] !== 'approved',
                'is_current' => $targetLocale === $currentLocale,
                'available' => $available,
                'href' => $available ? $href : null,
            ];
        })->all();
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function publicRoute(string $routeName, string $locale, array $parameters = []): string
    {
        if ($locale === 'ja') {
            $japaneseRouteName = str_starts_with($routeName, 'public.')
                ? 'public.ja.'.substr($routeName, strlen('public.'))
                : $routeName;

            return route($japaneseRouteName, $parameters);
        }

        return route($routeName, ['locale' => $locale, ...$parameters]);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function sitemapUrl(string $routeName, string $locale, array $parameters = []): string
    {
        return $this->canonicalUrl($routeName, $locale, $parameters);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function canonicalUrl(string $routeName, string $locale, array $parameters = []): string
    {
        $path = parse_url($this->publicRoute($routeName, $locale, $parameters), PHP_URL_PATH);
        $path = $path === null || $path === false || $path === '' ? '/' : $path;
        abort_unless(is_string($path) && str_starts_with($path, '/'), 500);

        return (string) config('public_site.canonical_origin').$path;
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    private function publicDocuments(): array
    {
        $categories = config('documents.categories', []);
        $documents = Document::query()
            ->published()
            ->with('currentVersion.mediaAsset')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('category_key');

        return collect($categories)->mapWithKeys(function (string $label, string $key) use ($documents): array {
            $items = $documents->get($key, collect())->map(function (Document $document): array {
                $version = $document->currentVersion;

                return [
                    'id' => $document->getKey(),
                    'title' => $document->title,
                    'description' => $document->description,
                    'revision_date' => $version?->revision_date?->format('Y.m.d'),
                    'version_label' => $version?->version_label,
                    'file_url' => route('public.ja.documents.file', $document),
                ];
            })->values()->all();

            return $items === [] ? [] : [$label => $items];
        })->all();
    }

    private function isPublicNotFoundRequest(Request $request): bool
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return false;
        }

        if ($request->is(
            'admin', 'admin/*',
            'api', 'api/*',
            'build', 'build/*',
            'images', 'images/*',
            'fonts', 'fonts/*',
            'storage', 'storage/*',
        )) {
            return false;
        }

        return pathinfo($request->path(), PATHINFO_EXTENSION) === '';
    }

    /**
     * @param  array<string, mixed>|null  $currentArticle
     * @param  array<int, array<string, mixed>>  $languages
     * @return array<int, array{hreflang:string,href:string}>
     */
    private function hreflangAlternates(string $pageKey, ?array $currentArticle, array $languages, string $canonical): array
    {
        if (! config('public_site.indexing', false) || $canonical === '') {
            return [];
        }

        $currentLanguage = collect($languages)->firstWhere('is_current', true);
        if ($currentLanguage === null) {
            return [];
        }

        $currentLocale = (string) $currentLanguage['locale'];
        if (! $this->publication->isPublicationCandidate($currentLocale, $pageKey, $currentArticle)) {
            return [];
        }

        $eligible = collect($languages)->filter(function (array $language) use ($pageKey, $currentArticle): bool {
            if (! $language['available'] || ! is_string($language['href']) || $language['href'] === '') {
                return false;
            }

            // 記事は全言語で同じものを指すので、そのまま各言語の掲載可否を見ればよい
            return $this->publication->isPublicationCandidate((string) $language['locale'], $pageKey, $currentArticle);
        })->values();

        if ($eligible->count() < 2) {
            return [];
        }

        $alternates = $eligible->map(function (array $language): array {
            $path = parse_url((string) $language['href'], PHP_URL_PATH);
            $path = $path === null || $path === false || $path === '' ? '/' : $path;

            return [
                'hreflang' => (string) config("public_site.locales.{$language['locale']}.html_lang"),
                'href' => (string) config('public_site.canonical_origin').$path,
            ];
        })->all();

        $japanese = collect($alternates)->firstWhere('hreflang', 'ja');
        if ($japanese !== null) {
            $alternates[] = ['hreflang' => 'x-default', 'href' => (string) $japanese['href']];
        }

        return $alternates;
    }
}
