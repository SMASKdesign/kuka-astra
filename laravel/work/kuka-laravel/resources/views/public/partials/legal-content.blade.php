<article class="privacy-document legal-document">
    @if (!empty($legalDocument['introduction']))
        <div class="privacy-document__introduction legal-document__introduction">
            @foreach ($legalDocument['introduction'] as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </div>
    @endif

    @foreach ($legalDocument['sections'] as $section)
        <section class="privacy-document__section legal-document__section" aria-labelledby="{{ $legalIdPrefix }}-section-{{ $section['number'] }}{{ $legalContext ?? '' }}">
            <h2 id="{{ $legalIdPrefix }}-section-{{ $section['number'] }}{{ $legalContext ?? '' }}">
                <span>{{ $section['number_label'] ?? $section['number'] }}</span>{{ $section['heading_separator'] ?? '' }}{{ $section['title'] }}
            </h2>
            @foreach ($section['blocks'] as $block)
                @if ($block['type'] === 'paragraph')
                    <p>{{ $block['text'] }}</p>
                @elseif ($block['type'] === 'linked_paragraph')
                    <p>{{ $block['before'] }}<a href="{{ route($block['link']['route']) }}">{{ $block['link']['label'] }}</a>{{ $block['after'] }}</p>
                @elseif ($block['type'] === 'list')
                    <ul>
                        @foreach ($block['items'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @elseif ($block['type'] === 'details')
                    <dl>
                        @foreach ($block['items'] as $item)
                            <div>
                                <dt>{{ $item['term'] }}</dt>
                                <dd>{!! nl2br(e($item['description'])) !!}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            @endforeach
        </section>
    @endforeach

    <dl class="privacy-document__dates legal-document__dates">
        @foreach ($legalDocument['dates'] as $date)
            <div><dt>{{ $date['label'] }}</dt><dd>{{ $date['value'] }}</dd></div>
        @endforeach
    </dl>
</article>
