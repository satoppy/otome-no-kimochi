
<!doctype html>
<html lang="ja">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', e($site['title'].' — '.$site['tagline']))</title>
        <meta name="description" content="@yield('description', e($site['description']))">
        @if ($site['preview'])
            <meta name="robots" content="noindex, nofollow">
        @endif
        <link rel="canonical" href="@yield('canonical', e($site['domain'].'/'))">
        @include('partials.head')
        <meta property="og:type" content="@yield('og_type', 'website')">
        <meta property="og:title" content="@yield('title', e($site['title'].' — '.$site['tagline']))">
        <meta property="og:description" content="@yield('description', e($site['description']))">
        <meta property="og:url" content="@yield('canonical', e($site['domain'].'/'))">
        <meta property="og:image" content="@yield('og_image', e($site['domain'].'/images/commute.webp'))">
        <meta property="og:site_name" content="{{ $site['title'] }}">
        <meta name="twitter:card" content="summary_large_image">
    </head>
    <body>
        <a class="skip-link" href="#main-content">本文へ進む</a>

        <!-- ウィンドウ幅いっぱいの共通ヘッダー -->
        <header class="om-header" id="page-top" tabindex="-1">
            <div class="om-header-inner">
                <div class="om-brand">
                    <a class="om-logo" href="{{ route('home') }}" aria-label="{{ $site['title'] }} トップページ">
                        <img class="om-logo-title" src="/images/logo-title.webp?v=6" alt="{{ $site['title'] }}" width="768" height="279">
                    </a>
                    <p class="om-header-tagline">
                        @include('partials.tagline')
                    </p>
                </div>

                <span class="om-header-journal" aria-hidden="true">OTOME JOURNAL</span>

                <div class="om-actions">
                    <button class="om-menu-toggle" type="button" aria-haspopup="dialog" commandfor="site-menu" command="show-modal">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                        <span>メニュー</span>
                    </button>
                    <dialog class="om-header-panel" id="site-menu" aria-label="サイトメニュー">
                        <div class="om-header-dropdown">
                            <div class="om-menu-heading">
                                <a class="om-menu-brand" href="{{ route('home') }}">
                                    <img src="/images/logo-title.webp?v=6" alt="{{ $site['title'] }}" width="768" height="279">
                                </a>
                                <form method="dialog">
                                    <button class="om-menu-toggle" type="submit" autofocus>
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                            <path d="m6 6 12 12M6 18 18 6"></path>
                                        </svg>
                                        <span>閉じる</span>
                                    </button>
                                </form>
                            </div>
                            <p class="om-kicker">CATEGORY</p>
                            <h2>カテゴリー</h2>
                            @include('partials.nav')
                        </div>
                    </dialog>
                </div>
            </div>
        </header>

        <div class="om-layout">
            <!-- 中央：ページの内容 -->
            <div class="om-center">
                <main id="main-content">
                    @yield('body')
                </main>
            </div>

            <!-- PC右列：おすすめ記事・新着記事 -->
            <aside class="om-rail om-right" aria-label="記事の案内">
                @include('partials.picks')
                <section class="om-latest">
                    <p class="om-kicker">NEW ARTICLES</p>
                    <h2>新しいキモチ</h2>
                    @include('partials.articles', ['articles' => $latestArticles, 'showExcerpts' => false])
                </section>
            </aside>

            <!-- PC左列：記事を探す場所 -->
            <aside class="om-rail om-left" aria-label="記事を探す">
                <section>
                    <p class="om-kicker">CATEGORY</p>
                    <h2>カテゴリー</h2>
                    @include('partials.nav')
                </section>

                @include('partials.search')

                <div class="om-site-info">
                    <section class="om-left-about">
                        <p class="om-kicker">ABOUT THIS SITE</p>
                        <h2>このサイトについて</h2>
                        <img class="om-site-image" src="/images/about-site.webp" alt="大人の女性のための恋愛メディア　乙女のキモチ" width="1448" height="1086" loading="lazy">
                        <p class="om-site-description">ときめきも、欲ばりな本音も。<br>大人の女性のための恋愛メディア。</p>
                    </section>

                    <section class="om-koharu-profile">
                        <p class="om-kicker">ADMINISTRATOR</p>
                        <h2>サイトの管理人</h2>
                        <img class="om-site-image" src="/images/koharu-work.webp" alt="パソコンで仕事をする管理人の乙坂心春" width="960" height="720" loading="lazy">
                        <p class="om-site-description">乙坂 心春（おとさか こはる）です。<br>IT企業でシステムエンジニアとして働いています。</p>
                    </section>
                </div>
            </aside>
        </div>

        <!-- 全列の下に置く、ウィンドウ全幅の共通フッター -->
        <footer class="om-footer">
            <div class="om-footer-inner">
                <a class="om-footer-brand" href="{{ route('home') }}">
                    <img src="/images/logo-title.webp?v=6" alt="{{ $site['title'] }}" width="768" height="279" loading="lazy">
                </a>
                <p class="om-footer-tagline">@include('partials.tagline')</p>
                <div class="om-footer-scene">
                    <div class="om-footer-tree" aria-hidden="true">
                        <img class="om-footer-tree-image" src="/images/tree.png" alt="" width="949" height="1187" loading="lazy">
                        <img class="om-footer-fruit fruit-1" src="/images/mi-1.png" alt="" loading="lazy">
                        <img class="om-footer-fruit fruit-2" src="/images/mi-2.png" alt="" loading="lazy">
                        <img class="om-footer-fruit fruit-3" src="/images/mi-3.png" alt="" loading="lazy">
                    </div>
                    <div class="om-footer-girl">
                        <img class="om-footer-fruit fruit-4" src="/images/mi-4.png" alt="" loading="lazy">
                        <img class="om-footer-fruit fruit-5" src="/images/mi-5.png" alt="" loading="lazy">
                        <a class="om-footer-character" href="#page-top" aria-label="ページの先頭へ" title="ページの先頭へ">
                            <img src="/images/footer-girl.webp?v=2" alt="" width="170" height="360" loading="lazy">
                        </a>
                    </div>
                </div>
            </div>
            <small class="om-footer-copyright">© {{ now()->year }} 乙女のキモチ</small>
        </footer>
    </body>
</html>
