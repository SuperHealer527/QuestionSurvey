<?php

namespace App\Http\Controllers;

use App\Models\EventLink;
use App\Models\SurveyResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSurveyController extends Controller
{
    public function show(Request $request, EventLink $eventLink): View
    {
        $eventLink->loadMissing('surveyEvent.primaryQuestion.options', 'surveyEvent.secondaryQuestion.options');
        $event = $eventLink->surveyEvent;
        $permanentlyClosed = $request->boolean('answered');
        if ($permanentlyClosed || ! $eventLink->is_active || ! $event->isOpen()) {
            return view('survey.closed', compact('eventLink', 'event', 'permanentlyClosed'));
        }

        $question = $event->primaryQuestion;
        $responseId = null;
        if ($request->string('question')->value() === 'secondary' && $event->secondaryQuestion) {
            if (! $request->boolean('offline')) {
                $response = SurveyResponse::query()
                    ->where('event_link_id', $eventLink->id)
                    ->whereKey($request->integer('response'))
                    ->firstOrFail();
                abort_unless($response->answers()->where('question_id', $event->primary_question_id)->exists(), 404);
                $responseId = $response->id;
            }
            $question = $event->secondaryQuestion;
        }

        return view('survey.show', compact('eventLink', 'event', 'question', 'responseId'));
    }

    public function thanks(EventLink $eventLink): View
    {
        $eventLink->loadMissing('surveyEvent.primaryQuestion');

        return view('survey.thanks', ['eventLink' => $eventLink, 'event' => $eventLink->surveyEvent]);
    }
}
