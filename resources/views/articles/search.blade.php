@extends('layouts.site')
@section('title'){{ $query !== '' ? '「'.$query.'」の検索結果' : '記事を探す' }}{{ $page > 1 ? ' — '.$page.'ページ目' : '' }} | {{ $site['title'] }}@endsection
@section('description')タイトル・本文・タグから、今のキモチに合う記事を探せます。@endsection
@section('canonical'){{ $site['domain'] }}{{ route('search', ($query !== '' ? ['q' => $query] : []) + ($page > 1 ? ['page' => $page] : []), false) }}@endsection
@section('body')
<div class="om-body">
    <header class="om-list-heading"><p class="om-kicker">SEARCH</p><h1>記事を探す</h1><p>気になる言葉から、今のキモチに合う記事を。</p></header>
    <form class="om-search-page-form" action="{{ route('search') }}" method="get" role="search">
        <label for="search-keyword">気になる言葉を入力</label>
        <div class="om-search-row"><input id="search-keyword" type="search" name="q" value="{{ $query }}" maxlength="100" placeholder="例：LINE、年下、甘え方"><button type="submit" class="om-solid">検索</button></div>
    </form>
    @if ($query !== '')
        <p class="om-search-status" role="status">「{{ $query }}」の検索結果 <span class="om-count">全{{ $total }}件{{ $pages > 1 ? ' ／ '.$page.'ページ目' : '' }}</span></p>
        @if (count($articles)) @include('partials.articles')
        @else <p class="om-empty">記事が見つかりませんでした。言葉を短くしたり、別のキーワードで探してみてください。</p> @endif
        @include('partials.pagination', ['route' => 'search', 'parameters' => ['q' => $query]])
    @else <p class="om-search-status">気になる言葉を入れて、記事を探してみてください。</p> @endif
</div>
@endsection
