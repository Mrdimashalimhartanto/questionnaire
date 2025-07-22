<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelQuestionnaireRequest extends FormRequest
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
            'cancel_reason' => 'required|string|max:255',
        ];
    }

    public function cancelReason(): ?string
    {
        return $this->input('cancel_reason');
    }
}
