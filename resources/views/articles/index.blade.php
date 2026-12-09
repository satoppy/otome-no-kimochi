@extends('layouts.site')
@section('title')記事一覧{{ $page > 1 ? ' — '.$page.'ページ目' : '' }} | {{ $site['title'] }}@endsection
@section('description'){{ $site['title'] }}の記事一覧。恋のヒントやときめく物語、出会いの選び方を、新しい記事からお届けします。@endsection
@section('canonical'){{ $site['domain'] }}{{ route('articles.index', $page > 1 ? ['page' => $page] : [], false) }}@endsection
@section('body')
<div class="om-body">
    <header class="om-list-heading"><p class="om-kicker">ALL ARTICLES</p><h1>記事一覧</h1><p>今のキモチに合う、恋のヒントを。</p></header>
    @if (count($articles)) @include('partials.articles', ['showExcerpts' => true])
    @else <p class="om-empty">記事はただいま準備中です。</p> @endif
    @include('partials.pagination', ['route' => 'articles.index'])
</div>
@endsection
