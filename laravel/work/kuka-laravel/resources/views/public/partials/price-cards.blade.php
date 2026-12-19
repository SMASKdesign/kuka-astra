@php
    $priceCardMetalIcons = [
        'GOLD' => 'images/icons/metal/Kuka_icon_Gold_Au_adjusted.webp',
        'SILVER' => 'images/icons/metal/Kuka_icon_Silver_Ag_adjusted.webp',
        'PLATINUM' => 'images/icons/metal/Kuka_icon_Platinum_Pt_adjusted.webp',
        'PALLADIUM' => 'images/icons/metal/Kuka_icon_Palladium_Pd_adjusted.webp',
    ];
@endphp
@php($visibleCardMetals = $cardMetals ?? $prices['metals'])
<div class="prices-card-grid prices-card-grid--count-{{ min(count($visibleCardMetals), 4) }}" data-count="{{ count($visibleCardMetals) }}" role="list" aria-label="{{ $prices['copy']['cards']['group_label'] }}">
    @forelse ($visibleCardMetals as $metal)
        @php($rising = ($metal['change'] ?? 0) >= 0)
        <div class="prices-card" style="--prices-accent: {{ $metal['accent'] }}" data-metal-code="{{ $metal['code'] }}" data-price-basis="{{ $metal['price_basis'] ?? 'legacy_representative' }}">
            @if (($metal['price_basis'] ?? '') === 'kuka_baseline')<span class="sr-only">{{ $prices['copy']['cards']['baseline_label'] }}</span>@endif
            <span class="prices-card__heading">
                <span class="prices-card__symbol" aria-hidden="true"><img src="{{ asset($priceCardMetalIcons[$metal['code']]) }}" alt="" width="1254" height="1254"></span>
                <strong>{{ $metal['name'] }}</strong><small class="prices-metal-english">{{ $metal['englishName'] }}</small>
            </span>
            <span class="prices-card__price">{{ $metal['representative'] === null ? '—' : number_format($metal['representative']) }}<small>{{ $metal['unit'] }}</small></span>
            @if ($metal['change'] !== null)
                <span class="prices-card__change{{ $rising ? ' is-positive' : ' is-negative' }}">
                    <small>{{ $prices['copy']['cards']['change'] }}</small>
                    <span class="prices-card__arrow" aria-hidden="true">{{ $rising ? '↗' : '↘' }}</span>
                    {{ $rising ? '+' : '' }}{{ number_format($metal['change']) }}{{ $prices['copy']['table']['currency'] }}
                </span>
            @else
                <span class="prices-card__change"><small>{{ $prices['copy']['cards']['change'] }}</small>—</span>
            @endif
            <div class="prices-daily-trend">@include('public.partials.home-daily-trend', ['dailyTrend' => $prices['daily_trends'][$metal['id']] ?? []])</div>
        </div>
    @empty
        <p class="prices-empty" role="status">{{ $prices['copy']['cards']['empty'] }}</p>
    @endforelse
</div>
