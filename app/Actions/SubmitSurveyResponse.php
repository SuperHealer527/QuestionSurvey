<?php

namespace App\Actions;

use App\Enums\LinkMode;
use App\Enums\QuestionType;
use App\Models\EventLink;
use App\Models\Question;
use App\Models\SurveyResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitSurveyResponse
{
    /** @param array<string, mixed> $data */
    public function handle(EventLink $link, array $data, ?string $ipAddress, ?string $userAgent): SurveyResponse
    {
        $link->loadMissing('surveyEvent.primaryQuestion.options', 'surveyEvent.secondaryQuestion.options');
        $event = $link->surveyEvent;

        $answeredAt = filled($data['answered_at'] ?? null) ? Carbon::parse($data['answered_at']) : now();
        if (! $link->is_active || ! $event->isOpenAt($answeredAt)) {
            throw ValidationException::withMessages(['survey' => 'このアンケートは現在受け付けていません。']);
        }

        $question = collect([$event->primaryQuestion, $event->secondaryQuestion])
            ->filter()
            ->firstWhere('id', (int) $data['question_id']);

        if (! $question instanceof Question) {
            throw ValidationException::withMessages(['question_id' => 'このイベントの質問ではありません。']);
        }

        return DB::transaction(function () use ($link, $event, $question, $data, $ipAddress, $userAgent, $answeredAt): SurveyResponse {
            $deviceHash = hash('sha256', (string) $data['device_key']);
            $dedupeKey = $link->mode === LinkMode::Personal ? hash('sha256', $link->id.'|'.$deviceHash) : null;

            if ($dedupeKey !== null) {
                $existingForDevice = SurveyResponse::query()->where('dedupe_key', $dedupeKey)->first();
                if ($existingForDevice && $existingForDevice->client_submission_id !== $data['client_submission_id']) {
                    throw ValidationException::withMessages(['survey' => 'この端末からは既に回答済みです。']);
                }
            }

            $previousResponse = SurveyResponse::query()
                ->where('event_link_id', $link->id)
                ->where('device_key', $deviceHash)
                ->where('client_submission_id', '!=', $data['client_submission_id'])
                ->latest('started_at')
                ->first();
            $suspectedRapid = $previousResponse !== null
                && $previousResponse->started_at->diffInSeconds($answeredAt) < $event->primaryQuestion->cooldown_seconds;

            try {
                $response = SurveyResponse::query()->firstOrCreate(
                    ['event_link_id' => $link->id, 'client_submission_id' => $data['client_submission_id']],
                    [
                        'organization_id' => $link->organization_id,
                        'survey_event_id' => $event->id,
                        'device_key' => $deviceHash,
                        'dedupe_key' => $dedupeKey,
                        'started_at' => $answeredAt,
                        'suspected_rapid' => $suspectedRapid,
                        'ip_hash' => $ipAddress ? hash_hmac('sha256', $ipAddress, (string) config('app.key')) : null,
                        'user_agent' => $userAgent,
                    ],
                );
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['survey' => 'この端末からは既に回答済みです。']);
            }

            if ($question->is($event->secondaryQuestion) && ! $response->answers()->where('question_id', $event->primary_question_id)->exists()) {
                throw ValidationException::withMessages(['survey' => '先に1問目へ回答してください。']);
            }

            if (! $response->answers()->where('question_id', $question->id)->exists()) {
                $answerData = $this->validatedAnswer($question, $data);
                $response->answers()->create($answerData + [
                    'question_id' => $question->id,
                    'answered_at' => $answeredAt,
                ]);
            }

            $hasSecondary = $event->secondary_question_id !== null;
            $answeredSecondary = $hasSecondary && $response->answers()->where('question_id', $event->secondary_question_id)->exists();
            if (! $hasSecondary || $answeredSecondary) {
                $response->update(['completed_at' => $response->completed_at ?? now()]);
            }

            return $response->fresh(['answers']);
        }, 3);
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function validatedAnswer(Question $question, array $data): array
    {
        $skipped = (bool) Arr::get($data, 'skipped', false);
        if ($skipped) {
            if (! $question->allow_skip) {
                throw ValidationException::withMessages(['skipped' => 'この質問はスキップできません。']);
            }

            return ['skipped' => true];
        }

        return match ($question->type) {
            QuestionType::Buttons => $this->buttonAnswer($question, $data),
            QuestionType::Scale => $this->scaleAnswer($question, $data),
            QuestionType::Combination => $this->combinationAnswer($question, $data),
        };
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function buttonAnswer(Question $question, array $data): array
    {
        $option = $question->options->firstWhere('id', (int) Arr::get($data, 'option_id'));
        if ($option === null) {
            throw ValidationException::withMessages(['option_id' => '回答を選択してください。']);
        }

        return ['question_option_id' => $option->id, 'numeric_value' => $option->score, 'skipped' => false];
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function scaleAnswer(Question $question, array $data): array
    {
        $value = Arr::get($data, 'numeric_value');
        if (! is_numeric($value) || $value < $question->scale_min || $value > $question->scale_max) {
            throw ValidationException::withMessages(['numeric_value' => '範囲内の評価を選択してください。']);
        }

        return ['numeric_value' => $value, 'skipped' => false];
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function combinationAnswer(Question $question, array $data): array
    {
        $one = (string) Arr::get($data, 'axis_one_value');
        $two = (string) Arr::get($data, 'axis_two_value');
        if (! in_array($one, $question->axis_one_values ?? [], true) || ! in_array($two, $question->axis_two_values ?? [], true)) {
            throw ValidationException::withMessages(['axis_one_value' => '回答の組み合わせを選択してください。']);
        }

        return ['axis_one_value' => $one, 'axis_two_value' => $two, 'skipped' => false];
    }
}
