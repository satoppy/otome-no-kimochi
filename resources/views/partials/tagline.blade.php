@foreach (array_filter(explode('。', $site['tagline'])) as $sentence)
{{ $sentence }}。@if (!$loop->last)<br>@endif
@endforeach
