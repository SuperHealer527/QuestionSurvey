<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSurveyEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->canManage() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'group_name' => ['nullable', 'string', 'max:255'],
            'venue' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'primary_question_id' => [
                'required',
                Rule::exists('questions', 'id')->where('organization_id', $this->user()->organization_id)->whereNull('deleted_at'),
            ],
            'secondary_question_id' => [
                'nullable',
                'different:primary_question_id',
                Rule::exists('questions', 'id')->where('organization_id', $this->user()->organization_id)->whereNull('deleted_at'),
            ],
        ];
    }
}
