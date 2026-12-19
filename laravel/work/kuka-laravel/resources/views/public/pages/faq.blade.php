@extends('public.layouts.app')
@php
    $seo = $site['seo']['faq'];
@endphp
@section('content')
    <section class="legal-hero" aria-labelledby="page-title">
        <div class="public-container legal-hero__inner">
            @include('public.partials.ja-eyebrow', ['eyebrowSource' => 'FAQ', 'eyebrowJa' => [], 'eyebrowClass' => 'eyebrow'])
            <h1 id="page-title">よくあるご質問</h1>
            <p>貴金属の買取・査定について、よくいただくご質問をご案内します。</p>
        </div>
    </section>
    <section class="faq-master-page">
        <div class="public-container faq-master-page__inner">
            @forelse ($publicFaqs as $category => $faqs)
                <section class="faq-master-category" aria-labelledby="faq-category-{{ $loop->index }}">
                    <h2 id="faq-category-{{ $loop->index }}">{{ $category }}</h2>
                    <div class="faq-master-list">
                        @foreach ($faqs as $faq)
                            <details>
                                <summary><span aria-hidden="true">Q.</span>{{ $faq['question'] }}</summary>
                                <p>{{ $faq['answer'] }}</p>
                            </details>
                        @endforeach
                    </div>
                </section>
            @empty
                <p class="faq-master-page__empty">現在公開中のよくあるご質問はありません。</p>
            @endforelse
        </div>
    </section>
@endsection
