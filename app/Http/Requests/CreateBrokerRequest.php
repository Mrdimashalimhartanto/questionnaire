<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateBrokerRequest extends FormRequest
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
            'broker_name' => ['required', 'string', 'max:255', 'min:3'],
        ];
    }

    public function messages(): array
    {
        return [
            'broker_name.required' => 'Nama broker wajib diisi.',
            'broker_name.min' => 'Nama broker minimal 3 karakter.',
            'broker_name.max' => 'Nama broker maksimal 255 karakter.',
        ];
    }
}
