@extends('layouts.admin')
@section('title', 'ユーザ一覧')
@section('body')
<header class="om-admin-toolbar"><h1>ユーザ一覧 <small>全{{ $count }}件</small></h1><a class="om-admin-primary" href="{{ route('admin.users', ['new' => 1]) }}">新規作成</a></header>
@if ($error)<p class="om-admin-errors" role="alert">{{ $error }}</p>@endif
<div class="om-admin-table om-users-table"><table>
    <colgroup><col class="om-users-no-column"><col class="om-users-short-column"><col><col class="om-users-short-column"><col class="om-users-role-column"><col class="om-users-actions-column"></colgroup>
    <thead><tr><th scope="col">No</th><th scope="col">ユーザID</th><th scope="col">パスワード</th><th scope="col">表示名</th><th scope="col">権限</th><th scope="col">操作</th></tr></thead>
    <tbody>
    @foreach ($rows as $key => $row)
        @php
            $formId = 'user-'.$key;
            $self = $row['no'] === auth()->user()->no;
            $hasArticles = ($articleCounts[$row['no']] ?? 0) > 0;
        @endphp
        <tr>
            <td>{{ $row['no'] ?? '—' }}</td>
            <td><label class="om-admin-field"><span class="sr-only">ユーザID</span><input form="{{ $formId }}" type="text" name="id" value="{{ $row['id'] }}" minlength="3" maxlength="16" required autocomplete="off" autocapitalize="none" spellcheck="false"></label></td>
            <td><label class="om-admin-field"><span class="sr-only">パスワード</span><input form="{{ $formId }}" type="password" name="password" minlength="12" maxlength="64" autocomplete="new-password" @if ($row['no'] === null) required placeholder="12〜64文字" @else placeholder="変更する場合のみ入力" @endif></label></td>
            <td><label class="om-admin-field"><span class="sr-only">表示名</span><input form="{{ $formId }}" type="text" name="name" value="{{ $row['name'] }}" maxlength="32" required autocomplete="off"></label></td>
            <td><label class="om-admin-field"><span class="sr-only">権限</span><select form="{{ $formId }}" name="role" aria-label="権限" required>
                @foreach ($roles as $value => $label) @if (!$self || $value === 1)<option value="{{ $value }}" @selected($row['role'] == $value)>{{ $label }}</option>@endif @endforeach
            </select></label></td>
            <td>
                <div class="om-users-actions">
                    <form id="{{ $formId }}" method="post" action="{{ route('admin.users') }}" novalidate>@csrf<input type="hidden" name="no" value="{{ $row['no'] }}"><button class="om-admin-primary" type="submit">保存</button></form>
                    @if ($row['no'] === null)<a class="om-admin-secondary" href="{{ route('admin.users') }}">取消</a>
                    @elseif ($self || $hasArticles)<button class="om-admin-secondary" type="button" disabled aria-describedby="user-delete-reason-{{ $key }}">削除</button>
                    @else <form method="post" action="{{ route('admin.users.delete', ['no' => $row['no']]) }}" onsubmit="return confirm('このユーザを削除しますか？');">@csrf<button class="om-admin-secondary" type="submit">削除</button></form>@endif
                </div>
                @if ($self)<p class="om-users-action-reason" id="user-delete-reason-{{ $key }}">ログイン中</p>
                @elseif ($hasArticles)<p class="om-users-action-reason" id="user-delete-reason-{{ $key }}">担当記事あり</p>@endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table></div>
@endsection
