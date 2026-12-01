<?php

namespace App\Http\Controllers;

use App\Models\ResponseAnswer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SummaryExportController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): StreamedResponse
    {
        abort_unless($request->user()->canManage(), 403);
        $eventIds = collect($request->input('event_ids', []))->map(fn ($id) => (int) $id)->filter();
        $answers = ResponseAnswer::query()
            ->whereHas('surveyResponse', function ($query) use ($request, $eventIds): void {
                $query->where('organization_id', $request->user()->organization_id)
                    ->when($eventIds->isNotEmpty(), fn ($eventQuery) => $eventQuery->whereIn('survey_event_id', $eventIds));
            })
            ->with(['question', 'option', 'surveyResponse.surveyEvent', 'surveyResponse.eventLink'])
            ->get();

        return response()->streamDownload(function () use ($answers): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['イベント', '催し名', '会場', '設置場所', '質問', '回答', '件数', '構成比', '平均点']);
            $groups = $answers->groupBy(fn (ResponseAnswer $answer) => $answer->surveyResponse->survey_event_id.'|'.$answer->surveyResponse->event_link_id.'|'.$answer->question_id);
            foreach ($groups as $group) {
                $first = $group->first();
                $total = $group->count();
                $average = $group->map(fn (ResponseAnswer $answer) => $answer->option?->score ?? $answer->numeric_value)
                    ->filter(fn ($score) => $score !== null)
                    ->map(fn ($score) => (float) $score)
                    ->average();
                $counts = $group->groupBy(fn (ResponseAnswer $answer) => $this->answerLabel($answer))->map->count();
                foreach ($counts as $label => $count) {
                    fputcsv($output, [
                        $first->surveyResponse->surveyEvent->name,
                        $first->surveyResponse->surveyEvent->group_name,
                        $first->surveyResponse->surveyEvent->venue,
                        $first->surveyResponse->eventLink->location_name,
                        $first->question->prompt,
                        $label,
                        $count,
                        number_format($count / $total * 100, 1).'%',
                        $average === null ? '' : number_format($average, 2),
                    ]);
                }
            }
            fclose($output);
        }, 'survey-summary-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function answerLabel(ResponseAnswer $answer): string
    {
        if ($answer->skipped) {
            return '答えない';
        }

        return $answer->option?->label
            ?? ($answer->axis_one_value && $answer->axis_two_value
                ? $answer->axis_one_value.' / '.$answer->axis_two_value
                : (string) $answer->numeric_value);
    }
}
