@extends('layouts.site')
@section('body')
@forelse ($features as $feature)
    @php
        $summary = app(\App\Services\ArticleContent::class)->format($feature->body);
        $headingTag = $loop->first ? 'h1' : 'h2';
        $headingId = $loop->first ? 'om-feature-title' : 'om-feature-title-'.$loop->iteration;
    @endphp
    <section class="om-hero" aria-labelledby="{{ $headingId }}">
        <a class="om-feature-link" href="{{ route('articles.show', ['slug' => $feature->slug]) }}" aria-labelledby="{{ $headingId }}">
            @if ($summary['image'])
            <div class="om-cover"><img src="{{ $summary['image']['src'] }}" alt="" width="960" height="640" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif></div>
            @endif
            <div class="om-hero-copy">
                @include('partials.labels', ['article' => $feature])
                <{{ $headingTag }} class="om-feature-title" id="{{ $headingId }}">{!! nl2br(e($feature->title)) !!}</{{ $headingTag }}>
                @if ($summary['excerpt'])<p class="om-hero-excerpt">{{ $summary['excerpt'] }}</p>@endif
            </div>
        </a>
    </section>
@empty
    <div class="om-body"><h1>新しいキモチ、準備中。</h1></div>
@endforelse
<div class="om-body"><a class="om-more" href="{{ route('articles.index') }}">記事をもっと読む</a></div>
@endsection
