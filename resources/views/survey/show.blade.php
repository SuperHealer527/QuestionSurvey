@extends('layouts.survey')
@section('title', $event->name)
@section('content')
<main class="survey-shell" data-survey data-endpoint="{{ route('api.survey-responses.store', $eventLink) }}" data-link-token="{{ $eventLink->token }}" data-mode="{{ $eventLink->mode->value }}" data-response-id="{{ $responseId }}" data-secondary="{{ $question->is($event->secondaryQuestion) ? '1' : '0' }}">
    <p class="survey-event">{{ $event->name }} ／ {{ $event->venue }} ／ {{ $eventLink->location_name }}</p>
    @if($question->is($event->secondaryQuestion))<p class="survey-kicker">あと1問です（回答しなくても構いません）</p>@endif
    <h1 class="survey-title {{ $question->type === \App\Enums\QuestionType::Combination ? 'demographic-title' : '' }}">{{ $question->prompt }}</h1>
    @if($question->type === \App\Enums\QuestionType::Buttons)
        <div class="answer-grid" style="grid-template-columns:repeat({{ min(4, max(2, $question->options->count())) }},minmax(0,1fr))">
            @foreach($question->options as $option)<button class="answer-button" type="button" data-answer data-option-id="{{ $option->id }}" style="--answer-color:{{ $option->color }};--answer-bg:#f4f7fb"><span aria-hidden="true" style="font-size:64px">{{ $option->icon ?: ['◎','○','△','×'][$loop->index % 4] }}</span><span class="answer-label">{{ $option->label }}</span></button>@endforeach
        </div>
    @elseif($question->type === \App\Enums\QuestionType::Scale)
        <div class="scale-grid">@foreach(range($question->scale_min, $question->scale_max) as $value)<button class="scale-button" type="button" data-answer data-numeric-value="{{ $value }}">{{ $value }}</button>@endforeach</div><div class="scale-labels"><span>低い</span><span>高い</span></div>
    @else
        <p class="demographic-note">当てはまる組み合わせを1つ選んでください。</p>
        <div class="combination-answer-grid" style="grid-template-columns:repeat({{ count($question->axis_two_values ?? []) }},minmax(0,1fr))">@foreach($question->axis_one_values ?? [] as $one)@foreach($question->axis_two_values ?? [] as $two)<button class="combination-answer" type="button" data-answer data-axis-one="{{ $one }}" data-axis-two="{{ $two }}">{{ $one }}・{{ $two }}</button>@endforeach @endforeach</div>
    @endif
    @if($question->allow_skip)<button class="demo-skip" type="button" data-answer data-skipped="1">{{ $question->skip_label ?: '回答しない' }}</button>@endif
    @if($question->is($event->secondaryQuestion) && $question->allow_skip)<p class="timeout-note"><span data-timeout-count>15</span>秒後に自動で完了します。</p>@endif
    <p class="survey-help">選択すると自動で送信されます。</p>
    <div class="survey-error" data-survey-error hidden></div>
    <p class="unsent" data-unsent>未送信 0件</p>
</main>
@endsection
@push('scripts')
<script>window.surveyConfig=@json(['questionId'=>$question->id,'thanksUrl'=>route('survey.thanks',$eventLink)]);</script>
<script src="{{ asset('assets/js/survey.js') }}" defer></script>
@endpush
