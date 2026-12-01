@extends('layouts.survey')
@section('title', '受付終了')
@section('content')
<p class="closed-event">{{ $event->name }} ／ {{ $event->venue }}</p><main class="closed-panel"><svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="48" fill="#e3ebf7"/><path d="M60 33v31l21 13" fill="none" stroke="currentColor" stroke-width="8" stroke-linecap="round"/></svg><h1 class="closed-title">受付を終了しました</h1><p class="closed-copy">ご協力ありがとうございました。</p></main>
@endsection
