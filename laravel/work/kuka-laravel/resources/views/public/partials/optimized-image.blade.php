@php
    $deliveryImagePath = in_array($imagePath, [
        'images/pages/hero-prices.png', 'images/pages/hero-company.png',
        'images/pages/hero-items.png', 'images/pages/hero-process.png', 'images/pages/hero-contact.png',
    ], true) ? str_replace('.png', '-delivery.webp', $imagePath) : $imagePath;
    $deliveryImagePath = [
        'images/pages/items/01_ingot.png' => 'images/pages/items/01_ingot-delivery.webp',
        'images/pages/items/02_coin_medal.png' => 'images/pages/items/02_coin_medal-delivery.webp',
        'images/pages/items/03_jewelry.png' => 'images/pages/items/03_jewelry-delivery.webp',
        'images/pages/items/04_silver_precious_products.png' => 'images/pages/items/04_silver_precious_products-delivery.webp',
        'images/pages/items/05_broken_scrap.png' => 'images/pages/items/05_broken_scrap-delivery.webp',
        'images/pages/items/06_industrial_materials.png' => 'images/pages/items/06_industrial_materials-delivery.webp',
        'images/pages/hero-news-001.webp' => 'images/pages/hero-news-001-delivery.webp',
        'images/brand/fv-background.jpeg' => 'images/brand/fv-background-delivery.webp',
    ][$deliveryImagePath] ?? $deliveryImagePath;
    $avifImagePath = in_array($deliveryImagePath, [
        'images/pages/company-background-hq-2x-20260917.webp',
        'images/pages/contact-background-hq-2x-20260917.webp',
        'images/pages/items-background-hq-2x-20260917.webp',
        'images/pages/news-background-hq-2x-20260917.webp',
        'images/pages/prices-background-hq-2x-20260917.webp',
        'images/pages/process-background-hq-2x-20260917.webp',
    ], true) ? str_replace('.webp', '.avif', $deliveryImagePath) : null;
    // 買取品目カードは表示幅が最大541pxなので、狭い画面では720px版を選ばせる（カード指定時のみ）。
    $cardFullWidth = ($imageCard ?? false) ? ([
        'images/pages/items/01_ingot-delivery.webp' => 960,
        'images/pages/items/02_coin_medal-delivery.webp' => 960,
        'images/pages/items/03_jewelry-delivery.webp' => 960,
        'images/pages/items/04_silver_precious_products-delivery.webp' => 960,
        'images/pages/items/05_broken_scrap-delivery.webp' => 960,
        'images/pages/items/06_industrial_materials-delivery.webp' => 960,
        'images/pages/hero-prices-delivery.webp' => 1280,
        'images/pages/hero-items-delivery.webp' => 1280,
        'images/brand/fv-background-delivery.webp' => 960,
    ][$deliveryImagePath] ?? null) : null;
    $cardSrcset = $cardFullWidth
        ? asset(str_replace('.webp', '-720.webp', $deliveryImagePath)).' 720w, '.asset($deliveryImagePath).' '.$cardFullWidth.'w'
        : null;
@endphp
@if ($avifImagePath)<picture><source srcset="{{ asset($avifImagePath) }}" type="image/avif">@endif
<img src="{{ asset($deliveryImagePath) }}" @if ($cardSrcset) srcset="{{ $cardSrcset }}" sizes="(max-width: 767px) calc(100vw - 34px), 541px" @endif alt="{{ $imageAlt }}" width="{{ $imageWidth ?? 1792 }}" height="{{ $imageHeight ?? 1024 }}" @if($imageContain ?? false) style="object-fit:contain;background-color:#eeeae3" @endif @isset($imageClass) class="{{ $imageClass }}" @endisset @if($imageLazy ?? false) loading="lazy" @endif @if($imagePriority ?? false) fetchpriority="high" @endif @isset($imageStep) data-step="{{ $imageStep }}" @endisset>
@if ($avifImagePath)</picture>@endif
