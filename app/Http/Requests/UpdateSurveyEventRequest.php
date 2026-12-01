<?php

namespace App\Http\Requests;

use App\Models\SurveyEvent;
use Illuminate\Validation\ValidationException;

class UpdateSurveyEventRequest extends StoreSurveyEventRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $event = $this->route('survey_event');

        return $event instanceof SurveyEvent && ($this->user()?->can('update', $event) ?? false);
    }

    protected function passedValidation(): void
    {
        $event = $this->route('survey_event');

        if ($event instanceof SurveyEvent && $event->hasStarted() && (int) $this->integer('primary_question_id') !== $event->primary_question_id) {
            throw ValidationException::withMessages([
                'primary_question_id' => '開始済みイベントの1問目は変更できません。',
            ]);
        }
    }
}
