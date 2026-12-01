@extends('layouts.survey')
@section('title', 'ご回答ありがとうございました')
@section('content')
<main class="thanks-panel" data-thanks data-mode="{{ $eventLink->mode->value }}" data-token="{{ $eventLink->token }}" data-return-url="{{ route('survey.show', $eventLink) }}" data-seconds="{{ $event->primaryQuestion->cooldown_seconds }}">
    <svg viewBox="0 0 128 128" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"><circle cx="64" cy="64" r="54"/><path d="M40 66 L57 83 L90 48"/></svg>
    <h1 class="thanks-title">{{ $event->primaryQuestion->thank_you_message }}</h1>
    @if($eventLink->mode === \App\Enums\LinkMode::Shared)<p class="thanks-copy">まもなく最初の画面に戻ります<span class="visually-hidden">（<span data-countdown>{{ $event->primaryQuestion->cooldown_seconds }}</span>秒）</span></p>@else<p class="thanks-copy">回答を受け付けました</p>@endif
    <p class="unsent" data-unsent>未送信 0件</p>
</main>
@endsection
@push('scripts')<script src="{{ asset('assets/js/survey.js') }}" defer></script>@endpush
