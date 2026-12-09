@extends('layouts.admin')
@section('title', 'ログイン')
@section('body_class', 'om-admin-login-page')
@section('body')
<section class="om-admin-login" aria-labelledby="admin-login-heading">
    <h1 id="admin-login-heading">ログイン</h1>
    <form method="post" action="{{ route('login') }}" novalidate>
        @csrf
        <label class="om-admin-field" for="admin-username">ユーザID
            <input id="admin-username" name="username" type="text" value="{{ $username }}" maxlength="16" autocomplete="username" @if ($error) aria-describedby="admin-login-error" @endif required>
        </label>
        <label class="om-admin-field" for="admin-password">パスワード
            <input id="admin-password" name="password" type="password" autocomplete="current-password" @if ($error) aria-describedby="admin-login-error" @endif required>
        </label>
        @if ($error)<p id="admin-login-error" class="om-admin-error" role="alert">{{ $error }}</p>@endif
        <button class="om-admin-primary" type="submit">ログインする</button>
    </form>
</section>
@endsection
