<section class="om-usako-guide" aria-label="ウサ子の記事探しガイド">
<form action="{{ route('search') }}" method="get" class="om-usako-message" role="search" aria-label="今の気持ちから記事を検索">
    <div class="om-usako-greeting">
        <img class="om-usako-image" src="/images/usako.png" alt="上目づかいでほほえむウサ子" width="68" height="85">
        <label for="usako-keyword"><span>恋する私の道しるべ</span><span>大人の恋愛メディア</span></label>
        <img class="om-usako-carrot" src="/images/carrot2.png" alt="" width="128" height="141">
    </div>
    <div class="om-usako-field">
        <input id="usako-keyword" name="q" type="search" maxlength="100" placeholder="キーワードを入力">
        <button class="om-usako-search" type="submit" aria-label="検索">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"></circle><path d="m16 16 4.5 4.5"></path></svg>
        </button>
    </div>
</form>
</section>
