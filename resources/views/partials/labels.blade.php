@if ($article->labels)
<p class="om-labels">@foreach ($article->labels as $label)<span>{{ $label }}</span>@endforeach</p>
@endif
