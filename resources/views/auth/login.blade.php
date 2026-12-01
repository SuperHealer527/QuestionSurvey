<!doctype html>
<html lang="ja">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ログイン｜{{ config('app.name') }}</title><link rel="stylesheet" href="{{ asset('assets/css/styles.css') }}"></head>
<body class="login-page">
<form class="login-card stack" method="post" action="{{ route('login.store') }}">
    @csrf
    <p class="brand">1問アンケート 管理</p>
    <div><h1 class="page-title">ログイン</h1><p class="page-intro">管理画面を利用するアカウントでログインしてください。</p></div>
    @if($errors->any())<div class="flash error">{{ $errors->first() }}</div>@endif
    <div class="field"><label for="email">メールアドレス</label><input class="input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus></div>
    <div class="field"><label for="password">パスワード</label><input class="input" id="password" name="password" type="password" autocomplete="current-password" required></div>
    <label class="checkbox-row"><input type="checkbox" name="remember" value="1"> ログイン状態を保持する</label>
    <button class="button primary" type="submit">ログイン</button>
</form>
</body></html>
