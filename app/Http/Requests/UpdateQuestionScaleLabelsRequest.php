<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuestionScaleLabelsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $question = $this->route('question');

        return $question instanceof Question
            && $question->type === QuestionType::Scale
            && ($this->user()?->can('view', $question) ?? false)
            && ($this->user()?->canManage() ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'scale_min_label' => ['nullable', 'string', 'max:100'],
            'scale_max_label' => ['nullable', 'string', 'max:100'],
        ];
    }
}
