@php
    $homeCta = $site['home']['final_cta'];
    $homeCtaActions = collect($homeCta['actions'])->sortBy(fn (array $action): int => $action['key'] === 'contact' ? 0 : 1);
@endphp
<section class="cta-band common-consultation" aria-labelledby="common-cta-title">
    <div class="public-container cta-band__inner">
        <div>
            @if($homeCta['eyebrow'] !== '')@include('public.partials.ja-eyebrow', ['eyebrowSource' => $homeCta['eyebrow'], 'eyebrowJa' => ['Contact' => 'お問い合わせ'], 'eyebrowClass' => 'eyebrow'])@endif
            <h2 id="common-cta-title">@include('public.partials.visual-copy', ['copy' => $homeCta['title']])</h2>
            <p>@include('public.partials.visual-copy', ['copy' => $homeCta['lead']])</p>
        </div>
        <div class="cta-band__actions">
            @foreach ($homeCtaActions as $action)
                @php
                    $actionHref = $actionUrls[$action['key']] ?? null;
                    $actionClass = $action['key'] === 'line' ? 'consultation-cta--line' : 'consultation-cta--primary';
                    $actionIcon = $action['key'] === 'line' ? 'line' : 'contact';
                    $actionBody = '<span class="consultation-cta__icon" aria-hidden="true">'.view('public.partials.home-dev-icon', ['name' => $actionIcon])->render().'</span>'
                        .'<span class="home-visual-action__copy"><strong>'.e($action['label']).'</strong>'.($action['description'] !== '' ? '<small>'.e($action['description']).'</small>' : '').'</span>';
                @endphp
                @if ($action['key'] === 'line')
                    @include('public.partials.line-action', [
                        'lineClass' => 'button consultation-cta '.$actionClass,
                        'lineDisabledClass' => 'is-disabled',
                        'lineBody' => $actionBody,
                    ])
                @elseif ($actionHref !== null)
                    <a class="button consultation-cta {{ $actionClass }}" href="{{ $actionHref }}">
                        <span class="consultation-cta__icon" aria-hidden="true">@include('public.partials.home-dev-icon', ['name' => $actionIcon])</span>
                        <span class="home-visual-action__copy"><strong>{{ $action['label'] }}</strong>@if($action['description'] !== '')<small>{{ $action['description'] }}</small>@endif</span>
                    </a>
                @else
                    <button type="button" class="button consultation-cta {{ $actionClass }} is-disabled" disabled aria-label="{{ $site['ui']['line_unavailable_aria'] }}">
                        <span class="consultation-cta__icon" aria-hidden="true">@include('public.partials.home-dev-icon', ['name' => $actionIcon])</span>
                        <span class="home-visual-action__copy"><strong>{{ $action['label'] }}</strong>@if($action['description'] !== '')<small>{{ $action['description'] }}</small>@endif</span>
                    </button>
                @endif
            @endforeach
        </div>
    </div>
</section>
