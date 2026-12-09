@if ($pages > 1)
<nav class="om-pagination" aria-label="記事一覧のページ切り替え">
    @if ($page > 1)<a href="{{ route($route, ($parameters ?? []) + ($page > 2 ? ['page' => $page - 1] : [])) }}" rel="prev">← 前へ</a>@endif
    <span aria-current="page">{{ $page }} / {{ $pages }}</span>
    @if ($page < $pages)<a href="{{ route($route, ($parameters ?? []) + ['page' => $page + 1]) }}" rel="next">次へ →</a>@endif
</nav>
@endif
