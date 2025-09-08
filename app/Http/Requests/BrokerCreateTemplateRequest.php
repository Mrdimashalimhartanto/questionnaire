<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class BrokerCreateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $raw = $this->input('expired_in_days');

        // HANYA normalisasi kosong → null. Jangan cast numeric string ke int.
        $normalized = ($raw === '' || $raw === null) ? null : $raw;

        $this->merge([
            'external_id' => trim((string) $this->input('external_id')),
            'template_id' => trim((string) $this->input('template_id')),
            'callback_url' => $this->input('callback_url'),
            'redirect_url' => $this->input('redirect_url'),
            'expired_in_days' => $normalized,
            'email_to' => strtolower(trim((string) $this->input('email_to'))),
        ]);
    }

    public function rules(): array
    {
        $maxDays = 365;

        return [
            'external_id' => 'required|string',
            'template_id' => 'required|string|exists:questionnaires,questionnaire_id',
            'callback_url' => 'nullable|url',
            'redirect_url' => 'nullable|url',

            // strict integer: harus number JSON (tanpa quote), >=1, <=365
            'expired_in_days' => [
                'required',
                'integer',
                "min:1",
                "max:{$maxDays}",
                function (string $attribute, $value, \Closure $fail) {
                    // Tolak bila dikirim sebagai string (misal: "10")
                    if (is_string($value)) {
                        $fail('Masa berlaku (hari) harus dikirim sebagai number JSON tanpa tanda kutip (contoh: 10).');
                    }
                },
            ],

            'email_to' => 'required|email:rfc,dns|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'expired_in_days.required' => 'Masa berlaku (hari) wajib diisi.',
            'expired_in_days.integer' => 'Masa berlaku (hari) harus berupa angka bulat.',
            'expired_in_days.min' => 'Masa berlaku (hari) minimal 1 (tidak boleh 0).',
            'expired_in_days.max' => 'Masa berlaku (hari) maksimal :max hari.',
            'template_id.exists' => 'Template ID tidak ditemukan.',
            'callback_url.url' => 'Callback URL tidak valid.',
            'redirect_url.url' => 'Redirect URL tidak valid.',
            'email_to.email' => 'Email tujuan tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return ['expired_in_days' => 'Masa berlaku (hari)'];
    }

    // Pastikan API selalu balas JSON 422 saat validasi gagal (bukan HTML redirect)
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'meta' => [
                'code' => 422,
                'status' => 'fail',
                'message' => 'Validasi gagal',
            ],
            'errors' => $validator->errors(),
        ], 422));
    }
}
