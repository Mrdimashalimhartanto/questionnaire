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


    public function getQnrId()
    {
        return $this->input('qnr_id');
    }

    public function getAnswersJson(): ?array
    {
        return $this->input('answers_json');
    }

    // public function messages(): array
    // {
    //     return [
    //         'questionnaire_id.required' => 'ID questionnaire wajib diisi.',
    //         'questionnaire_id.exists' => 'ID questionnaire tidak ditemukan.',
    //         'answers_json.json' => 'Format answers_json harus JSON yang valid.',
    //     ];
    // }
}
