@extends('layouts.survey')
@section('title', '受付終了')
@section('content')
<p class="closed-event">{{ $event->name }}</p><main class="closed-panel" data-closed data-permanent="{{ $permanentlyClosed ? '1' : '0' }}" data-refresh-url="{{ route('survey.show', $eventLink) }}"><svg viewBox="0 0 128 128" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"><circle cx="64" cy="64" r="54"/><path d="M64 34 V66 L85 79"/></svg><h1 class="closed-title">ただいまの時間は回答できません。</h1><p class="unsent" data-unsent>未送信 0件</p></main>
@endsection
@push('scripts')<script src="{{ asset('assets/js/survey.js') }}" defer></script>@endpush
