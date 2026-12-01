<?php

namespace App\Http\Controllers;

use App\Models\SurveyResponse;
use Illuminate\Http\Request;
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
        $responses = SurveyResponse::query()
            ->where('organization_id', $request->user()->organization_id)
            ->when($eventIds->isNotEmpty(), fn ($query) => $query->whereIn('survey_event_id', $eventIds))
            ->with(['surveyEvent', 'eventLink', 'answers.question', 'answers.option'])
            ->lazyById(500);

        return response()->streamDownload(function () use ($responses): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['回答ID', 'イベント', 'グループ', '会場', '設置場所', '端末押下日時', 'サーバー受信日時', '質問', '回答', 'スコア', '連続回答疑い']);
            foreach ($responses as $response) {
                foreach ($response->answers as $answer) {
                    $value = $answer->skipped
                        ? 'スキップ'
                        : ($answer->option?->label ?? ($answer->axis_one_value && $answer->axis_two_value
                            ? $answer->axis_one_value.' / '.$answer->axis_two_value
                            : $answer->numeric_value));
                    fputcsv($output, [
                        $response->id,
                        $response->surveyEvent->name,
                        $response->surveyEvent->group_name,
                        $response->surveyEvent->venue,
                        $response->eventLink->location_name,
                        $answer->answered_at?->format('Y-m-d H:i:s'),
                        $answer->created_at?->format('Y-m-d H:i:s'),
                        $answer->question->prompt,
                        $value,
                        $answer->option?->score ?? $answer->numeric_value,
                        $response->suspected_rapid ? 'はい' : 'いいえ',
                    ]);
                }
            }
            fclose($output);
        }, 'survey-answers-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
