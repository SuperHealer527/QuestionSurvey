@extends('layouts.survey')
@section('title', $event->name)
@section('content')
@php
    $isSecondary = $question->is($event->secondaryQuestion);
    $surveyConfig = [
        'questionId' => $question->id,
        'thanksUrl' => route('survey.thanks', $eventLink),
        'returnUrl' => route('survey.show', $eventLink),
        'closedUrl' => route('survey.show', ['eventLink' => $eventLink, 'answered' => 1]),
        'secondaryUrl' => $event->secondaryQuestion ? route('survey.show', ['eventLink' => $eventLink, 'question' => 'secondary', 'offline' => 1]) : null,
        'offlineUrls' => array_values(array_filter([
            route('survey.show', $eventLink),
            $event->secondaryQuestion ? route('survey.show', ['eventLink' => $eventLink, 'question' => 'secondary', 'offline' => 1]) : null,
            route('survey.thanks', $eventLink),
        ])),
    ];
    $answerCount = $question->options->count();
    $answerColumns = match (true) {
        $answerCount <= 4 => max(2, $answerCount),
        $answerCount <= 6 => 3,
        $answerCount <= 8 => 4,
        $answerCount === 9 => 3,
        default => 5,
    };
@endphp
<main class="survey-shell {{ $isSecondary ? 'secondary-survey' : '' }}" data-survey data-endpoint="{{ route('api.survey-responses.store', $eventLink) }}" data-link-token="{{ $eventLink->token }}" data-mode="{{ $eventLink->mode->value }}" data-response-id="{{ $responseId }}" data-secondary="{{ $isSecondary ? '1' : '0' }}" data-ends-at="{{ $event->ends_at->toIso8601String() }}">
    @if($isSecondary)<div class="survey-topbar"><p class="question-progress">質問 2 / 2</p></div>@endif
    @if($question->type === \App\Enums\QuestionType::Combination)
        <h1 class="survey-title demographic-title">{{ $question->prompt }}</h1>
    @else
        <div class="survey-title-slot"><h1 class="survey-title">{{ $question->prompt }}</h1></div>
    @endif
    @if($question->type === \App\Enums\QuestionType::Buttons)
        <div @class(['answer-grid', 'answer-grid-many' => $answerCount > 4]) style="--answer-columns:{{ $answerColumns }}">
            @foreach($question->options as $option)
                <button class="answer-button answer-tone-{{ ($loop->index % 4) + 1 }}" type="button" data-answer data-option-id="{{ $option->id }}" style="--answer-color:{{ $option->color }}">
                    @if(($option->icon ?? 'face') === 'star')
                    <svg class="answer-face" aria-hidden="true" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="6" stroke-linejoin="round"><path d="M60 12 74 43 108 47 83 70 90 104 60 87 30 104 37 70 12 47 46 43Z"/></svg>
                    @elseif(($option->icon ?? 'face') === 'circle')
                    <svg class="answer-face" aria-hidden="true" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="8"><circle cx="60" cy="60" r="45"/></svg>
                    @elseif(($option->icon ?? 'face') !== 'none')
                    <svg class="answer-face" aria-hidden="true" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round">
                        <circle cx="60" cy="60" r="50"/><circle cx="42" cy="50" r="4.5" fill="currentColor" stroke="none"/><circle cx="78" cy="50" r="4.5" fill="currentColor" stroke="none"/>
                        @switch($loop->index % 4)
                            @case(0)<path d="M34 68 Q60 98 86 68"/>@break
                            @case(1)<path d="M38 72 Q60 88 82 72"/>@break
                            @case(2)<path d="M40 78 H80"/>@break
                            @default <path d="M38 86 Q60 66 82 86"/>
                        @endswitch
                    </svg>
                    @endif
                    <span class="answer-label">{{ $option->label }}</span>
                </button>
            @endforeach
        </div>
    @elseif($question->type === \App\Enums\QuestionType::Scale)
        <p class="scale-instruction">{{ $question->scale_min }}@if(filled($question->scale_min_label))（{{ $question->scale_min_label }}）@endif〜{{ $question->scale_max }}@if(filled($question->scale_max_label))（{{ $question->scale_max_label }}）@endifでお答えください</p>
        <div class="scale-grid" style="--scale-count:{{ ($question->scale_max - $question->scale_min) + 1 }}">@foreach(range($question->scale_min, $question->scale_max) as $value)<button class="scale-button" type="button" data-answer data-numeric-value="{{ $value }}">{{ $value }}</button>@endforeach</div>
        @if(filled($question->scale_min_label) || filled($question->scale_max_label))<div class="scale-labels"><span>@if(filled($question->scale_min_label))<b aria-hidden="true">‹</b> {{ $question->scale_min_label }}@endif</span><span>@if(filled($question->scale_max_label)){{ $question->scale_max_label }} <b aria-hidden="true">›</b>@endif</span></div>@endif
    @else
        <p class="demographic-note">あてはまるボタンを1つ押してください</p>
        <p class="demographic-privacy">回答は統計にのみ使います</p>
        <div class="demographic-desktop" style="grid-template-columns:88px repeat({{ count($question->axis_one_values ?? []) }},minmax(0,1fr))">
            @foreach($question->axis_two_values ?? [] as $two)
                <p class="demographic-axis">{{ $two }}</p>
                @foreach($question->axis_one_values ?? [] as $one)<button class="combination-answer" type="button" data-answer data-axis-one="{{ $one }}" data-axis-two="{{ $two }}"><strong>{{ $one }}</strong><span>{{ $two }}</span></button>@endforeach
            @endforeach
        </div>
        <div class="demographic-mobile">
            <div class="demographic-mobile-head" style="grid-template-columns:repeat({{ count($question->axis_two_values ?? []) }},minmax(0,1fr))">@foreach($question->axis_two_values ?? [] as $two)<strong>{{ $two }}</strong>@endforeach</div>
            @foreach($question->axis_one_values ?? [] as $one)<div class="demographic-mobile-row" style="grid-template-columns:repeat({{ count($question->axis_two_values ?? []) }},minmax(0,1fr))">@foreach($question->axis_two_values ?? [] as $two)<button class="combination-answer" type="button" data-answer data-axis-one="{{ $one }}" data-axis-two="{{ $two }}"><strong>{{ $one }}</strong><span>{{ $two }}</span></button>@endforeach</div>@endforeach
        </div>
    @endif
    @if($question->allow_skip)<button class="demo-skip" type="button" data-answer data-skipped="1">{{ $question->skip_label ?: '回答しない' }}</button>@endif
    @if($isSecondary && $eventLink->mode === \App\Enums\LinkMode::Shared)<p class="timeout-note">何も押さずに<span data-timeout-count>10</span>秒たつと、最初の画面に戻ります</p>@endif
    @if($question->type !== \App\Enums\QuestionType::Combination)<p class="survey-help">{{ $question->type === \App\Enums\QuestionType::Scale ? '数字を1つ押してください' : 'ボタンを1つ押してください' }}</p>@endif
    <div class="survey-error" data-survey-error hidden></div>
    <footer class="survey-meta-footer">
        <p class="survey-event">{{ $event->name }}</p>
        <p class="offline-readiness is-preparing" data-offline-readiness data-preparing-label="オフライン利用を準備しています…" data-ready-label="オフライン利用の準備ができました" data-unavailable-label="オフライン利用の準備には通信が必要です" aria-live="polite"><span class="offline-readiness-dot" aria-hidden="true"></span><span data-offline-readiness-text>オフライン利用を準備しています…</span></p>
    </footer>
    <p class="unsent" data-unsent>未送信 0件</p>
</main>
@endsection
@push('scripts')
<script>window.surveyConfig={{ Illuminate\Support\Js::from($surveyConfig) }};</script>
<script src="{{ asset('assets/js/survey.js') }}" defer></script>
@endpush
