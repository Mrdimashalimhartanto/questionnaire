<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitQuestionnaireRequest extends FormRequest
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
            'qnr_id' => 'required|string|exists:questionnaire_instances,qnr_id',
            'answers_json' => 'nullable|json'
        ];
    }

    public function messages()
    {
        return [
            'qnr_id.required' => 'QNR ID Wajib diisi.',
            'qnr_id.exists' => 'QNR ID Tidak ditemukan.',
            'answers_json.json' => 'Answers harus berupa JSON.',
        ];
    }
}
