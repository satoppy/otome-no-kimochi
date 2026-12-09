@extends('layouts.admin')

@section('title', '記事を編集')

@section('body')
    <header class="om-admin-toolbar">
        <h1>記事を編集</h1>
    </header>

    @if ($errors)
        <div class="om-admin-errors" role="alert">
            <p>保存できませんでした。入力内容を確認してください。</p>
            <ul>
                @foreach ($errors as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form class="om-admin-editor" method="post" action="{{ route('admin.articles.edit', ['no' => $article->no]) }}">
        @csrf
        <input type="hidden" name="revision" value="{{ $revision }}">
        @foreach ($uploadedImages as $src)
            <input type="hidden" name="uploaded_images[]" value="{{ $src }}">
        @endforeach

        <label class="om-admin-field" for="article-title">
            タイトル（公開時は必須）
            <input id="article-title" name="title" value="{{ $values['title'] }}" maxlength="128" aria-invalid="{{ isset($errors['title']) ? 'true' : 'false' }}"@if ($article->publish_at !== null) required @endif>
        </label>

        <div class="om-admin-field">
            <label for="article-body">本文（HTML・公開時は必須）</label>
            <div class="om-editor-tools" role="group" aria-label="本文にタグを挿入">
                <button type="button" data-insert-tag="h2">見出し h2</button>
                <button type="button" data-insert-tag="h3">小見出し h3</button>
                <button type="button" data-insert-tag="p">本文 p</button>
                <button type="button" data-insert-tag="ul">箇条書き ul</button>
                <button type="button" data-insert-tag="ol">番号付き ol</button>
                <button type="button" data-insert-tag="blockquote">引用</button>
                <button type="button" data-insert-tag="strong">太字</button>
            </div>
            <details class="om-editor-upload" data-upload-url="{{ route('admin.articles.upload', ['no' => $article->no]) }}" data-upload-token="{{ csrf_token() }}">
                <summary>画像を挿入</summary>
                <label class="om-admin-field" for="upload-image">画像ファイル
                    <input id="upload-image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="upload-help">
                </label>
                <label class="om-admin-field" for="upload-alt">画像の説明（alt）
                    <input id="upload-alt" type="text" maxlength="255" placeholder="例：パソコンで仕事をしている女性">
                </label>
                <p id="upload-help" class="om-admin-help">JPEG・PNG・WebP／2MB以内。本文のカーソル位置に挿入します。</p>
                <button type="button" class="om-admin-secondary" id="upload-insert">アップロードして挿入</button>
            </details>
            <p id="editor-message" class="om-editor-message" role="status" aria-live="polite"></p>
            <textarea id="article-body" class="om-admin-html" name="body" rows="18" spellcheck="false" aria-describedby="body-help" aria-invalid="{{ isset($errors['body']) || isset($errors['image']) ? 'true' : 'false' }}" placeholder="&lt;p&gt;本文を入力します。&lt;/p&gt;">{{ $values['body'] }}</textarea>
        </div>
        <p id="body-help" class="om-admin-help">文字を選択してボタンを押すと、タグで囲めます。h2は目次に反映されます。本文の最初の画像がアイキャッチになります。挿入後は「保存する」を押してください。</p>
        <p class="om-admin-help">保存すると、本文で使われていないアップロード画像を削除します。保存せずに戻った場合も、この記事を開き直して保存すると片付きます。ほかの記事で使用中の画像は残します。</p>
        <noscript><p>挿入ボタンを使うにはJavaScriptを有効にしてください。本文のHTMLは直接編集できます。</p></noscript>

        <div class="om-admin-actions">
            <a class="om-admin-secondary" href="{{ route('admin.articles') }}">戻る</a>
            <button type="submit" class="om-admin-primary">保存する</button>
        </div>
    </form>
    <script src="/admin-editor.js?v=20261209" defer></script>
@endsection
