<?php

namespace App\Http\Requests;

use App\Enums\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreQuestionRequest extends FormRequest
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
            'prompt' => ['required', 'string', 'max:1000'],
            'type' => ['required', Rule::enum(QuestionType::class)],
            'scale_min' => ['nullable', 'integer', 'between:0,9'],
            'scale_max' => ['nullable', 'integer', 'between:1,10', 'gt:scale_min'],
            'scale_min_label' => ['nullable', 'string', 'max:100'],
            'scale_max_label' => ['nullable', 'string', 'max:100'],
            'axis_one_name' => ['nullable', 'string', 'max:100'],
            'axis_one_values' => ['nullable', 'array', 'min:1', 'max:12'],
            'axis_one_values.*' => ['nullable', 'string', 'max:100'],
            'axis_two_name' => ['nullable', 'string', 'max:100'],
            'axis_two_values' => ['nullable', 'array', 'min:1', 'max:12'],
            'axis_two_values.*' => ['nullable', 'string', 'max:100'],
            'allow_skip' => ['sometimes', 'boolean'],
            'skip_label' => ['nullable', 'string', 'max:100'],
            'thank_you_message' => ['required', 'string', 'max:255'],
            'cooldown_seconds' => ['required', 'integer', 'between:0,60'],
            'options' => ['nullable', 'array', 'min:2', 'max:10'],
            'options.*.label' => ['nullable', 'string', 'max:100'],
            'options.*.color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'options.*.icon' => ['nullable', Rule::in(['face', 'face-very-happy', 'face-happy', 'face-neutral', 'face-sad', 'star', 'circle', 'none'])],
            'options.*.score' => ['nullable', 'integer', 'between:-10000,10000'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $type = $this->string('type')->value();
            $options = array_filter($this->input('options', []), fn (array $option) => filled($option['label'] ?? null));
            if ($type === QuestionType::Buttons->value && count($options) < 2) {
                $validator->errors()->add('options', 'ボタン形式は2つ以上の選択肢が必要です。');
            }
            if ($type === QuestionType::Scale->value && ($this->input('scale_min') === null || $this->input('scale_max') === null)) {
                $validator->errors()->add('scale_min', '段階評価の最小値と最大値を入力してください。');
            }
            if ($type === QuestionType::Combination->value) {
                $one = array_values(array_filter($this->input('axis_one_values', []), fn ($value) => filled($value)));
                $two = array_values(array_filter($this->input('axis_two_values', []), fn ($value) => filled($value)));
                if (count($one) === 0 || count($two) === 0) {
                    $validator->errors()->add('axis_one_values', '組み合わせ形式は両方の軸に選択肢が必要です。');
                } elseif (count(array_unique($one)) !== count($one) || count(array_unique($two)) !== count($two)) {
                    $validator->errors()->add('axis_one_values', '同じ軸に重複した選択肢は登録できません。');
                } elseif (count($one) * count($two) > 12) {
                    $validator->errors()->add('axis_one_values', '組み合わせボタンは合計12個以内にしてください。');
                }
            }
        }];
    }
}
