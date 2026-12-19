<section class="page-hero" aria-labelledby="page-title">
    @php
        // 2026-12-19: 完成イメージの写真を、開店後に撮った店内と宝飾の実物の写真に差し替え（説明文と中身が合うものを選んだ）。
        $headerPhotos = [
            'company' => 'images/pages/kuka-storefront.webp',
            'news' => 'images/astra/shop-lounge2-1600.webp',
            'contact' => 'images/astra/shop-window-1600.webp',
            'items' => 'images/astra/real-bust-1400.webp',
            'process' => 'images/astra/shop-room-1600.webp',
        ];
        $headerPhoto = $headerPhotos[$pageKey] ?? null;
    @endphp
    @if ($headerPhoto)
        @push('public-photo-styles')
            {{-- 旧デザインの写真見出し。画面は kuka-astra.css に移したので印刷時だけ効かせる。 --}}
            <link rel="stylesheet" href="{{ asset('css/store-photo-headers.css') }}?v=20261205" media="print">
        @endpush
        <div class="store-photo-header">
            <img src="{{ asset($headerPhoto) }}" alt="{{ $site['photo_alts'][$pageKey] }}" fetchpriority="high">
        </div>
    @else
        {{-- 実寸はデータ側に持たせる。指定が無いページは従来の 1792x1024 を使う。 --}}
        @include('public.partials.optimized-image', ['imagePath' => $hero['image'], 'imageAlt' => $hero['alt'], 'imageWidth' => $hero['width'] ?? 1792, 'imageHeight' => $hero['height'] ?? 1024, 'imageClass' => 'page-hero__image', 'imagePriority' => true])
    @endif
    <div class="page-hero__inner">
        <div class="page-hero__content" data-hero-content>
            @include('public.partials.ja-eyebrow', ['eyebrowSource' => $hero['eyebrow'], 'eyebrowJa' => ['News detail' => 'お知らせ'], 'eyebrowClass' => 'eyebrow'])
            <h1 id="page-title">{!! nl2br(e($hero['title'])) !!}</h1>
            <p class="page-hero__lead">{{ $hero['lead'] }}</p>
            @if (!empty($hero['actions']))
                <div class="page-hero__actions">
                    @foreach ($hero['actions'] as $action)
                        <a class="button {{ $action['style'] ?? '' }}" href="{{ $action['href'] }}">{{ $action['label'] }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
