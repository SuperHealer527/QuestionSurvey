@extends('layouts.survey')
@section('title', 'ご回答ありがとうございました')
@section('content')
<main class="thanks-panel" data-thanks data-mode="{{ $eventLink->mode->value }}" data-token="{{ $eventLink->token }}" data-return-url="{{ route('survey.show', $eventLink) }}" data-seconds="{{ $event->primaryQuestion->cooldown_seconds }}">
    <svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="52" fill="#e3ebf7"/><path d="M34 62l16 16 36-40" fill="none" stroke="currentColor" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/></svg>
    <h1 class="thanks-title">{{ $event->primaryQuestion->thank_you_message }}</h1>
    @if($eventLink->mode === \App\Enums\LinkMode::Shared)<p class="thanks-copy"><span data-countdown>{{ $event->primaryQuestion->cooldown_seconds }}</span>秒後に次の回答画面へ戻ります。</p>@else<p class="thanks-copy">画面を閉じてください。</p>@endif
</main>
@endsection
@push('scripts')<script src="{{ asset('assets/js/survey.js') }}" defer></script>@endpush
