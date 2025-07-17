<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BrokerCreateTemplateRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'external_id' => 'required|string',
            'template_id' => 'required|string|exists:questionnaires,questionnaire_id',
            'callback_url' => 'nullable|url',
            'redirect_url' => 'nullable|url',
            'expired_in_days' => 'nullable|integer|min:1|max:365',
            'phone_number' => 'required|string|min:10|max:20'

        ];
    }
}
