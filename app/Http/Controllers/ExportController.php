<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\SurveyEvent;
use App\Models\SurveyResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): StreamedResponse
    {
        abort_unless($request->user()->canManage(), 403);
        $eventIds = collect($request->input('event_ids', []))->map(fn ($id) => (int) $id)->filter();
        $primaryQuestionPrompt = SurveyEvent::query()
            ->where('organization_id', $request->user()->organization_id)
            ->when($eventIds->isNotEmpty(), fn ($query) => $query->whereIn('id', $eventIds))
            ->with('primaryQuestion:id,prompt')
            ->latest('starts_at')
            ->first()
            ?->primaryQuestion
            ?->prompt ?? '回答';
        $responses = SurveyResponse::query()
            ->where('organization_id', $request->user()->organization_id)
            ->whereHas('surveyEvent')
            ->when($eventIds->isNotEmpty(), fn ($query) => $query->whereIn('survey_event_id', $eventIds))
            ->with(['surveyEvent.primaryQuestion', 'surveyEvent.secondaryQuestion', 'eventLink', 'answers.question', 'answers.option'])
            ->lazyById(500);

        return response()->streamDownload(function () use ($responses, $primaryQuestionPrompt): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['回答ID', 'イベント', 'グループ', '会場', '設置場所', '端末押下日時', 'サーバー受信日時', $primaryQuestionPrompt, 'スコア', '年代と性別', '性別', '年代', '連続回答疑い']);
            foreach ($responses as $response) {
                $primaryAnswer = $response->answers->firstWhere('question_id', $response->surveyEvent->primary_question_id);
                $demographicAnswer = $this->demographicAnswer($response->answers, $response->surveyEvent->secondary_question_id);
                [$gender, $age] = $this->demographicValues($demographicAnswer);

                fputcsv($output, [
                    $response->id,
                    $response->surveyEvent->name,
                    $response->surveyEvent->group_name,
                    $response->surveyEvent->venue,
                    $response->eventLink->location_name,
                    $primaryAnswer?->answered_at?->format('Y-m-d H:i:s'),
                    $primaryAnswer?->created_at?->format('Y-m-d H:i:s'),
                    $this->answerValue($primaryAnswer),
                    $primaryAnswer?->option?->score ?? $primaryAnswer?->numeric_value,
                    collect([$gender, $age])->filter()->join(' / '),
                    $gender,
                    $age,
                    $response->suspected_rapid ? 'はい' : 'いいえ',
                ]);
            }
            fclose($output);
        }, 'survey-answers-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @param Collection<int, ResponseAnswer> $answers */
    private function demographicAnswer(Collection $answers, ?int $secondaryQuestionId): ?ResponseAnswer
    {
        $secondaryAnswer = $secondaryQuestionId === null ? null : $answers->firstWhere('question_id', $secondaryQuestionId);

        return $secondaryAnswer?->axis_one_value !== null || $secondaryAnswer?->axis_two_value !== null
            ? $secondaryAnswer
            : $answers->first(fn (ResponseAnswer $answer) => $answer->axis_one_value !== null || $answer->axis_two_value !== null);
    }

    /** @return array{0: string|null, 1: string|null} */
    private function demographicValues(?ResponseAnswer $answer): array
    {
        if ($answer === null || $answer->skipped) {
            return [null, null];
        }

        $question = $answer->question;
        $axisOneIsGender = $this->isGenderAxis($question, 'axis_one_name');
        $axisTwoIsAge = $this->isAgeAxis($question, 'axis_two_name');

        if ($axisOneIsGender || $axisTwoIsAge) {
            return [$answer->axis_one_value, $answer->axis_two_value];
        }

        return [$answer->axis_two_value, $answer->axis_one_value];
    }

    private function isGenderAxis(Question $question, string $attribute): bool
    {
        return Str::contains((string) $question->{$attribute}, ['性別', 'gender'], ignoreCase: true);
    }

    private function isAgeAxis(Question $question, string $attribute): bool
    {
        return Str::contains((string) $question->{$attribute}, ['年代', '年齢', 'age'], ignoreCase: true);
    }

    private function answerValue(?ResponseAnswer $answer): string|float|null
    {
        if ($answer === null) {
            return null;
        }

        if ($answer->skipped) {
            return 'スキップ';
        }

        return $answer->option?->label ?? $answer->numeric_value;
    }
}
