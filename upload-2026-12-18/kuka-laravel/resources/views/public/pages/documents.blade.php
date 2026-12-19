@extends('public.layouts.app')
@php
    $seo = [
        'title' => '各種書類・規約 | Kuka Precious Metals Japan',
        'description' => 'Kuka Precious Metals Japanのお取引に関する規約・ポリシーと、公開中の各種書類をご案内します。',
    ];
    $hero = ['image' => null];
@endphp
@section('content')
    <section class="legal-hero" aria-labelledby="page-title">
        <div class="public-container legal-hero__inner">
            @include('public.partials.ja-eyebrow', ['eyebrowSource' => 'DOCUMENTS & POLICIES', 'eyebrowJa' => [], 'eyebrowClass' => 'eyebrow'])
            <h1 id="page-title">各種書類・規約</h1>
            <p>お取引に関する規約・各種書類をご案内します。</p>
        </div>
    </section>

    <section class="documents-page-section">
        <div class="public-container documents-page-shell">
            <section class="documents-policy" aria-labelledby="documents-policy-title">
                <h2 id="documents-policy-title">規約・ポリシー</h2>
                <a class="documents-policy__link" href="{{ $publicRoute('public.privacy') }}">
                    <span>プライバシーポリシー</span>
                    <span aria-hidden="true">→</span>
                </a>
                <a class="documents-policy__link" href="{{ $publicRoute('public.terms') }}">
                    <span>買取規約</span>
                    <span aria-hidden="true">→</span>
                </a>
            </section>

            <section class="documents-library" aria-labelledby="documents-library-title">
                <div class="documents-library__heading">
                    @include('public.partials.ja-eyebrow', ['eyebrowSource' => 'PUBLIC DOCUMENTS', 'eyebrowJa' => [], 'eyebrowClass' => 'eyebrow'])
                    <h2 id="documents-library-title">各種書類</h2>
                </div>

                @forelse ($publicDocuments as $category => $documents)
                    <section class="documents-category" aria-labelledby="documents-category-{{ $loop->index }}">
                        <h3 id="documents-category-{{ $loop->index }}">{{ $category }}</h3>
                        <div class="documents-list">
                            @foreach ($documents as $document)
                                <article class="documents-row">
                                    <div class="documents-row__body">
                                        <h4>{{ $document['title'] }}</h4>
                                        @if ($document['description'])
                                            <p>{{ $document['description'] }}</p>
                                        @endif
                                        @if ($document['revision_date'] || $document['version_label'])
                                            <p class="documents-row__meta">
                                                @if ($document['revision_date'])<span>改定日 {{ $document['revision_date'] }}</span>@endif
                                                @if ($document['version_label'])<span>{{ $document['version_label'] }}</span>@endif
                                            </p>
                                        @endif
                                    </div>
                                    <a class="documents-row__action" href="{{ $document['file_url'] }}" target="_blank" rel="noopener">PDFを見る</a>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <p class="documents-library__empty">現在公開中のPDF書類はありません。</p>
                @endforelse
            </section>
        </div>
    </section>
@endsection
