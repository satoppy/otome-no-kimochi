@extends('layouts.admin')
@section('body')
<header class="om-admin-toolbar">
    <h1>記事一覧 <small>全{{ $total }}件</small></h1>
    <a class="om-admin-primary" href="{{ route('admin.articles', ['page' => 1, 'new' => 1]) }}">新規作成</a>
</header>
@if ($errors)
<div class="om-admin-errors" role="alert" id="management-errors">
    <p>{{ $submittedNo === 'new' ? '新しい記事は保存されていません。' : 'No '.$submittedNo.' の変更は保存されていません。' }}</p>
    <ul>@foreach ($errors as $message)<li>{{ $message }}</li>@endforeach</ul>
</div>
@endif
@if ($rows)
<div class="om-management-list">
@foreach ($rows as $id => $row)
    @php($isNew = $id === 'new')
    <form class="om-management-article" aria-label="{{ $isNew ? '新しい記事' : '記事 No '.$id }}"
        action="{{ route('admin.articles', ['page' => $page]) }}" method="post" novalidate
        data-management-form data-unsaved="{{ $submittedNo == $id && $errors ? 'true' : 'false' }}">
        @csrf
        <input type="hidden" name="no" value="{{ $isNew ? '' : $id }}">
        <div class="om-management-row">
            <div class="om-management-id"><span>No</span><strong>{{ $isNew ? '—' : $id }}</strong></div>
            @include('admin.field', ['key' => 'title', 'label' => 'タイトル', 'maxLength' => 128])
        </div>
        <div class="om-management-row">
            @include('admin.field', ['key' => 'slug', 'label' => 'スラッグ', 'maxLength' => 32])
            @include('admin.field', ['key' => 'labels', 'label' => 'ラベル'])
            @include('admin.field', ['key' => 'tags', 'label' => 'タグ'])
        </div>
        <div class="om-management-row">
            @include('admin.field', ['key' => 'publishAt', 'label' => '公開日時', 'type' => 'datetime-local'])
            <div class="om-management-options">
                @foreach (['top' => 'トップ', 'pick' => 'おすすめ'] as $key => $label)
                <label><span>{{ $label }}</span><input type="checkbox" name="row[{{ $key }}]" value="1" aria-label="No {{ $id }} の{{ $label }}" @checked($row[$key] === '1')></label>
                @endforeach
            </div>
            <label class="om-admin-field om-management-author">
                <span>投稿者</span>
                <select name="row[author]" aria-label="No {{ $id }} の投稿者" aria-invalid="{{ isset($errors[$id.'-author']) ? 'true' : 'false' }}">
                    @if (!array_key_exists($row['author'], $authors))<option value="" selected disabled>選択してください</option>@endif
                    @foreach ($authors as $authorNo => $authorName)<option value="{{ $authorNo }}" @selected($authorNo == $row['author'])>{{ $authorName }}</option>@endforeach
                </select>
            </label>
            <div class="om-management-actions">
                @if ($isNew)<button class="om-admin-secondary" type="button" disabled title="保存すると記事内容を編集できます。">記事内容</button>
                @else <a class="om-admin-secondary" href="{{ route('admin.articles.edit', ['no' => $id]) }}" aria-label="No {{ $id }} の記事内容">記事内容</a>@endif
                <button class="om-admin-primary" type="submit" aria-label="{{ $isNew ? '新しい記事を保存' : 'No '.$id.' を保存' }}">保存</button>
                @if ($isNew)<a class="om-admin-secondary" href="{{ route('admin.articles', ['page' => $page]) }}">取消</a>
                @else <button class="om-admin-secondary" type="submit" form="delete-article-{{ $id }}" aria-label="No {{ $id }} を削除">削除</button>@endif
            </div>
        </div>
        <input type="hidden" name="revision" value="{{ $revisions[$id] }}">
    </form>
    @if (!$isNew)
    <form id="delete-article-{{ $id }}" method="post" action="{{ route('admin.articles.delete', ['no' => $id]) }}" data-article-delete data-article-no="{{ $id }}" hidden>@csrf</form>
    @endif
@endforeach
</div>
@include('partials.pagination', ['route' => 'admin.articles'])
<script src="/admin-management.js?v=20261209" defer></script>
@else <p class="om-empty">記事はまだありません。</p>@endif
@endsection
