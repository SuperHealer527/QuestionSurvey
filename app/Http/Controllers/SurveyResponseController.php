<?php

namespace App\Http\Controllers;

use App\Actions\SubmitSurveyResponse;
use App\Http\Requests\StoreSurveyResponseRequest;
use App\Models\EventLink;
use Illuminate\Http\JsonResponse;

class SurveyResponseController extends Controller
{
    public function store(StoreSurveyResponseRequest $request, EventLink $eventLink, SubmitSurveyResponse $action): JsonResponse
    {
        $response = $action->handle($eventLink, $request->validated(), $request->ip(), $request->userAgent());
        $eventLink->loadMissing('surveyEvent.secondaryQuestion');
        $secondary = $eventLink->surveyEvent->secondaryQuestion;
        $hasSecondaryAnswer = $secondary && $response->answers->contains('question_id', $secondary->id);

        return response()->json([
            'response_id' => $response->id,
            'completed' => $response->completed_at !== null,
            'next_url' => $secondary && ! $hasSecondaryAnswer
                ? route('survey.show', ['eventLink' => $eventLink, 'response' => $response->id, 'question' => 'secondary'])
                : route('survey.thanks', $eventLink),
        ], $response->wasRecentlyCreated ? 201 : 200);
    }
}
