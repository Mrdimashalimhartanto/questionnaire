<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCallbackRequest extends FormRequest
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
            'qnr_id' => ['required', 'string', 'max:100'],
            'external_id' => ['nullable', 'string', 'max:150'],
            'template_id' => ['nullable', 'string', 'max:150'],
            'is_answered' => ['nullable'], // true/false bisa string dari sender
            'status' => ['nullable', 'string', 'max:50'],
            'submitted_at' => ['nullable', 'date'],
            'answers_json' => ['nullable'], // bisa array/string JSON
        ];
    }
}
