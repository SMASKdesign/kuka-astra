<?php

return [
    'indexing' => filter_var(env('PUBLIC_SITE_INDEXING', false), FILTER_VALIDATE_BOOL),
    'canonical_origin' => rtrim(env('PUBLIC_SITE_CANONICAL_ORIGIN', 'https://kukagold.co.jp'), '/'),
    'og_image_fallback' => 'images/brand/kuka-brand-ogp-common.png',

    /* 店舗の緯度経度（構造化データ用）。国土地理院の住所検索で「神田錦町一丁目14番地」を引いた値（2026-10-21）。
       住所を変えたときは null にするか引き直す。 */
    'store_geo' => ['latitude' => 35.693806, 'longitude' => 139.764252],

    /* 言語切替の表示と検索インデックス公開は独立して制御する。 */
    'language_switch' => filter_var(env('PUBLIC_SITE_LANGUAGE_SWITCH', false), FILTER_VALIDATE_BOOL),

    'locales' => [
        'ja' => ['html_lang' => 'ja', 'og_locale' => 'ja_JP'],
        'en' => ['html_lang' => 'en', 'og_locale' => 'en_US'],
        'zh' => ['html_lang' => 'zh-CN', 'og_locale' => 'zh_CN'],
        'ko' => ['html_lang' => 'ko', 'og_locale' => 'ko_KR'],
    ],

    'page_routes' => [
        'home' => 'public.home',
        'prices' => 'public.prices',
        'items' => 'public.items',
        'process' => 'public.process',
        'company' => 'public.company',
        'news' => 'public.news',
        'news_show' => 'public.news.show',
        'contact' => 'public.contact',
        'privacy' => 'public.privacy',
        'terms' => 'public.terms',
        'documents' => 'public.documents',
        'faq' => 'public.faq',
    ],

    /* Used by feature tests without editing .env or production fixture files. */
    'publication_overrides' => [],
];
