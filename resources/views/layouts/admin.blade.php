<!doctype html>
<html lang="ja">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', '記事一覧') | {{ $site['title'] }}</title>
    @include('partials.head')
</head>
<body class="om-admin-page @yield('body_class')">
<header class="om-admin-header"><div class="om-admin-header-inner">
    <p class="om-admin-header-title">{{ $site['title'] }} 管理画面</p>
    @auth
    <nav aria-label="管理メニュー">
        <a href="{{ route('admin.articles') }}" @if (request()->routeIs('admin.articles')) aria-current="page" @endif>記事一覧</a>
        @if (auth()->user()->isAdmin())<a href="{{ route('admin.users') }}" @if (request()->routeIs('admin.users*')) aria-current="page" @endif>ユーザ一覧</a>@endif
        <form class="om-admin-account" action="{{ route('admin.logout') }}" method="post">
            @csrf
            <span class="om-admin-username" title="ユーザID：{{ auth()->user()->id }}">{{ auth()->user()->name }}でログイン中</span>
            <button type="submit">ログアウト</button>
        </form>
    </nav>
    @endauth
</div></header>
<div class="om-admin"><main>
    @if (session('success'))<p class="om-admin-notice" role="status">{{ session('success') }}</p>@endif
    @if (session('error'))<p class="om-admin-errors" role="alert">{{ session('error') }}</p>@endif
    @yield('body')
</main></div>
@yield('footer')
</body></html>
