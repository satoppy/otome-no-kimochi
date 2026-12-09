@extends('layouts.site')
@section('title'){{ $article->title }} | {{ $site['title'] }}@endsection
@section('description'){{ $content['excerpt'] ?: $site['description'] }}@endsection
@section('canonical'){{ $site['domain'] }}{{ route('articles.show', ['slug' => $article->slug], false) }}@endsection
@section('og_type', 'article')
@section('og_image')@if ($content['image']){{ str_starts_with($content['image']['src'], '/') && !str_starts_with($content['image']['src'], '//') ? $site['domain'] : '' }}{{ $content['image']['src'] }}@else{{ $site['domain'] }}/images/commute.webp @endif @endsection
@section('body')
<div class="om-body">
    <article class="om-reading">
        <header>@include('partials.labels')
            <h1>{{ $article->title }}</h1>
            <p class="om-meta om-reading-meta">公開 <time datetime="{{ $article->publish_at->format('Y-m-d') }}">{{ $article->publish_at->format('Y/m/d') }}</time> ／ {{ $article->writer->name }}</p>
        </header>
        @if ($content['headings'])
        <nav class="om-toc" aria-label="この記事の目次"><p>この記事のキモチ</p><ol>@foreach ($content['headings'] as $heading)<li><a href="#{{ $heading['id'] }}">{{ $heading['title'] }}</a></li>@endforeach</ol></nav>
        @endif
        <div class="om-prose">{!! $content['html'] !!}</div>
        @if ($article->tags)<div class="om-article-tags" aria-label="記事のタグ">@foreach ($article->tags as $tag)<a href="{{ route('search', ['q' => $tag]) }}">#{{ $tag }}</a>@endforeach</div>@endif
    </article>
    @if (count($related))
    <section class="om-section"><div class="om-section-head"><div><p class="om-kicker">READ NEXT</p><h2>こんなキモチも、どうぞ</h2></div></div>@include('partials.articles', ['articles' => $related])</section>
    @endif
    <a class="om-more" href="{{ route('articles.index') }}">記事一覧へ戻る <span aria-hidden="true">↗</span></a>
</div>
@endsection
