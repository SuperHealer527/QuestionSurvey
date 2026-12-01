@extends('layouts.admin')
@section('title', 'ユーザー')
@section('content')
<div class="page-head"><div><h1 class="page-title">ユーザー管理</h1><p class="page-intro">同じ組織の管理画面ユーザーを管理します。</p></div></div>
<form class="card row" method="post" action="{{ route('organization.settings.update') }}">@csrf @method('put')<div class="field" style="max-width:220px"><label for="reference-threshold">「参考値」と表示する件数</label><input class="input" id="reference-threshold" type="number" min="1" max="100" name="reference_threshold" value="{{ auth()->user()->organization->reference_threshold }}" required></div><p class="hint">この件数未満の集計値には「参考値」と表示します。</p><button class="button primary" type="submit">集計設定を保存</button></form>
<div class="split">
    <section class="card split-main">
        <div class="table-wrap"><table class="data-table" style="min-width:980px">
            <thead><tr><th>名前</th><th>メールアドレス</th><th>権限</th><th>新しいパスワード（任意）</th><th>確認</th><th>操作</th></tr></thead>
            <tbody>@foreach($users as $user)
                <tr>
                    <td><input class="input" form="update-user-{{ $user->id }}" name="name" value="{{ $user->name }}" required></td>
                    <td><input class="input" form="update-user-{{ $user->id }}" type="email" name="email" value="{{ $user->email }}" required></td>
                    <td><select class="select" form="update-user-{{ $user->id }}" name="role">@foreach(\App\Enums\UserRole::cases() as $role)<option value="{{ $role->value }}" @selected($user->role === $role)>{{ ['owner'=>'所有者','admin'=>'管理者','viewer'=>'閲覧のみ'][$role->value] }}</option>@endforeach</select></td>
                    <td><input class="input" form="update-user-{{ $user->id }}" type="password" name="password" minlength="8" autocomplete="new-password"></td>
                    <td><input class="input" form="update-user-{{ $user->id }}" type="password" name="password_confirmation" minlength="8" autocomplete="new-password"></td>
                    <td><div class="row"><button class="button small" form="update-user-{{ $user->id }}" type="submit">更新</button>@if(auth()->user()->isNot($user))<form method="post" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('削除しますか？')">@csrf @method('delete')<button class="button small danger" type="submit">削除</button></form>@endif</div></td>
                </tr>
            @endforeach</tbody>
        </table></div>
        @foreach($users as $user)<form id="update-user-{{ $user->id }}" method="post" action="{{ route('users.update', $user) }}">@csrf @method('put')</form>@endforeach
        {{ $users->links() }}
    </section>
    <form class="card stack split-side" method="post" action="{{ route('users.store') }}">@csrf
        <h2 class="card-title">ユーザーを追加</h2>
        <div class="field"><label>名前</label><input class="input" name="name" required></div>
        <div class="field"><label>メールアドレス</label><input class="input" type="email" name="email" required></div>
        <div class="field"><label>権限</label><select class="select" name="role"><option value="admin">管理者</option><option value="viewer">閲覧のみ</option><option value="owner">所有者</option></select></div>
        <div class="field"><label>パスワード</label><input class="input" type="password" name="password" minlength="8" required></div>
        <div class="field"><label>パスワード確認</label><input class="input" type="password" name="password_confirmation" minlength="8" required></div>
        <button class="button primary" type="submit">追加する</button>
    </form>
</div>
@endsection
