<section class="om-picks" id="om-popular">
    <p class="om-kicker">EDITOR’S PICKS</p><h2>いま読みたい話</h2>
    <ul class="om-ranking">
    @foreach ($picks as $article)
        @php($image = app(\App\Services\ArticleContent::class)->format($article->body)['image'])
        <li><a class="om-card-link" href="{{ route('articles.show', ['slug' => $article->slug]) }}" aria-label="{{ $article->title }}">
            @if ($image)<span class="om-ranking-image"><img src="{{ $image['src'] }}" alt="" width="480" height="320" loading="lazy"></span>@endif
            <div class="om-card-copy">@include('partials.labels')<p class="om-ranking-title">{{ $article->title }}</p></div>
        </a></li>
    @endforeach
    </ul>
</section>
