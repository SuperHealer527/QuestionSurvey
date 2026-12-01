<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '管理画面')｜{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/styles.css') }}">
    @stack('head')
</head>
<body class="admin-page">
<header class="admin-header">
    <div class="admin-header-inner">
        <p class="brand">1問アンケート 管理</p>
        <nav class="admin-nav" aria-label="メインメニュー">
            <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>ダッシュボード</a>
            @if(auth()->user()->canManage())
                <a href="{{ route('survey-events.index') }}" @if(request()->routeIs('survey-events.*', 'event-links.*')) aria-current="page" @endif>イベント</a>
                <a href="{{ route('questions.index') }}" @if(request()->routeIs('questions.*')) aria-current="page" @endif>質問</a>
                <a href="{{ route('exports.index') }}" @if(request()->routeIs('exports.*')) aria-current="page" @endif>データ出力</a>
            @endif
            @if(auth()->user()->role === \App\Enums\UserRole::Owner)
                <a href="{{ route('users.index') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif>ユーザー</a>
            @endif
        </nav>
        <div class="admin-account">
            <span>{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="link-button" type="submit">ログアウト</button></form>
        </div>
    </div>
</header>
<main class="admin-main">
    @if(session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())
        <div class="flash error" role="alert"><ul class="error-list">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
<script src="{{ asset('assets/js/admin.js') }}" defer></script>
@stack('scripts')
</body>
</html>
