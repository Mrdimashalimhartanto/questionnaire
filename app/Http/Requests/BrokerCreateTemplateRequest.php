<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class BrokerCreateTemplateRequest extends FormRequest
{

    // Callback Request 
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // expired_in_days: biarkan seperti logika kamu
        $rawDays = $this->input('expired_in_days');
        $normalizedDays = ($rawDays === '' || $rawDays === null) ? null : $rawDays;

        // ✅ kosong ("", "   ") -> null agar lolos rule nullable|url
        $cbRaw = trim((string) $this->input('callback_url'));
        $callbackUrl = ($cbRaw === '') ? null : $cbRaw;

        // (opsional) treatment sama untuk redirect_url
        $redirRaw = trim((string) $this->input('redirect_url'));
        $redirectUrl = ($redirRaw === '') ? null : $redirRaw;

        $this->merge([
            'external_id' => trim((string) $this->input('external_id')),
            'template_id' => trim((string) $this->input('template_id')),
            'callback_url' => $callbackUrl,   // ✅ normalized
            'redirect_url' => $redirectUrl,   // ✅ normalized
            'expired_in_days' => $normalizedDays,
            'email_to' => strtolower(trim((string) $this->input('email_to'))),
        ]);
    }

    public function rules(): array
    {
        $maxDays = 365;

        return [
            'external_id' => 'required|string',
            'template_id' => 'required|string|exists:questionnaires,questionnaire_id',

            // ✅ kosong/null diperbolehkan; kalau ada nilainya harus URL valid
            'callback_url' => 'nullable|url',
            'redirect_url' => 'nullable|url',

            'expired_in_days' => [
                'required',
                'integer',
                'min:1',
                "max:{$maxDays}",
                function (string $attribute, $value, \Closure $fail) {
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