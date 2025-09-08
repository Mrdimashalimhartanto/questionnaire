<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CreateBrokerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // atur sesuai kebutuhan guard
    }

    public function rules(): array
    {
        return [
            'broker_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc,dns', 'max:191', 'unique:brokers,email'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email sudah terdaftar. Gunakan email lain.',
        ];
    }
}
