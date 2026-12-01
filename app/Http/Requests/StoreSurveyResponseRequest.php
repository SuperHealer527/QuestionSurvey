<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSurveyResponseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'client_submission_id' => ['required', 'uuid'],
            'device_key' => ['required', 'string', 'min:16', 'max:128'],
            'response_id' => ['nullable', 'integer', 'min:1'],
            'question_id' => ['required', 'integer', 'min:1'],
            'option_id' => ['nullable', 'integer', 'min:1'],
            'numeric_value' => ['nullable', 'numeric'],
            'axis_one_value' => ['nullable', 'string', 'max:255'],
            'axis_two_value' => ['nullable', 'string', 'max:255'],
            'skipped' => ['sometimes', 'boolean'],
            'answered_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }
}
