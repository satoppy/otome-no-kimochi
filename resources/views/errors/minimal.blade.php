<!doctype html><html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>@yield('code') | {{ config('site.title') }}</title>@include('partials.head')</head>
<body class="om-admin-page"><main class="om-admin">
<h1>@yield('message')</h1><p>状態を確認して、もう一度お試しください。</p>
<p><a href="{{ request()->is('admin', 'admin/*') ? route('login') : route('home') }}">トップへ戻る</a></p>
</main></body></html>
