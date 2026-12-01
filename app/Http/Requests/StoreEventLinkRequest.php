<?php

namespace App\Http\Requests;

use App\Enums\LinkMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventLinkRequest extends FormRequest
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
            'location_name' => ['required', 'string', 'max:255'],
            'mode' => ['required', Rule::enum(LinkMode::class)],
        ];
    }
}
