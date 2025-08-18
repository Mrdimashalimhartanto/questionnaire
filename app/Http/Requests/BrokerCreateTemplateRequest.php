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

    protected function prepareForValidation(): void
    {
        $this->merge([
            'external_id' => trim((string) $this->input('external_id')),
            'template_id' => trim((string) $this->input('template_id')),
            'callback_url' => $this->input('callback_url'),
            'redirect_url' => $this->input('redirect_url'),
            'expired_in_days' => $this->input('expired_in_days'),
            'email_to' => strtolower(trim((string) $this->input('email_to'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'external_id' => 'required|string',
            'template_id' => 'required|string|exists:questionnaires,questionnaire_id',
            'callback_url' => 'nullable|url',
            'redirect_url' => 'nullable|url',
            'expired_in_days' => 'nullable|integer|min:1|max:365',
            'email_to' => 'required|email:rfc,dns|max:255',
            // 'phone_number' => 'required|string|min:10|max:20'
        ];
    }
}
