<section class="page-hero" aria-labelledby="page-title">
    @php
        $headerPhotos = [
            'company' => 'images/pages/kuka-storefront.webp',
            'news' => 'images/pages/store-photos/header-news.webp',
            'contact' => 'images/pages/store-photos/header-contact.webp',
            'items' => 'images/pages/store-photos/header-items.webp',
            'process' => 'images/pages/store-photos/header-process.webp',
        ];
        $headerPhoto = $headerPhotos[$pageKey] ?? null;
    @endphp
    @if ($headerPhoto)
        @push('public-photo-styles')
            <link rel="stylesheet" href="{{ asset('css/store-photo-headers.css') }}?v=20261205">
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
            <span class="eyebrow">{{ $hero['eyebrow'] }}</span>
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
