<div class="om-articles">
@foreach ($articles as $article)
    @php($summary = app(\App\Services\ArticleContent::class)->format($article->body, 60))
    <article class="om-article">
        <a href="{{ route('articles.show', ['slug' => $article->slug]) }}" class="om-card-link" aria-label="{{ $article->title }}">
            @if ($summary['image'])
            <span class="om-thumb"><img src="{{ $summary['image']['src'] }}" alt="" loading="lazy" width="480" height="320"></span>
            @endif
            <div class="om-card-copy">
                @include('partials.labels')
                <h3>{{ $article->title }}</h3>
                @if (($showExcerpts ?? false) && $summary['excerpt'])<p class="om-card-excerpt">{{ $summary['excerpt'] }}</p>@endif
            </div>
        </a>
    </article>
@endforeach
</div>
