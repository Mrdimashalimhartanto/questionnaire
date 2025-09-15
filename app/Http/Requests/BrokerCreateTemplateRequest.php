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


    /**
     * Sanitasi & normalisasi ringan:
     * - Trim semua string
     * - "" -> null untuk field nullable (callback_url, redirect_url)
     */
    protected function prepareForValidation(): void
    {
        // --- tambahan aman: trim seluruh string di payload ---
        $payload = $this->all();
        array_walk_recursive($payload, function (&$v) {
            if (is_string($v)) {
                $v = trim($v);
            }
        });
        // ----------------------------------------------------

        // expired_in_days: biarkan seperti logika kamu
        $rawDays = $payload['expired_in_days'] ?? $this->input('expired_in_days');
        $normalizedDays = ($rawDays === '' || $rawDays === null) ? null : $rawDays;

        // ✅ kosong ("", "   ") -> null agar lolos rule nullable|url
        $cbRaw = trim((string) ($payload['callback_url'] ?? $this->input('callback_url')));
        $callbackUrl = ($cbRaw === '') ? null : $cbRaw;

        // (opsional) treatment sama untuk redirect_url
        $redirRaw = trim((string) ($payload['redirect_url'] ?? $this->input('redirect_url')));
        $redirectUrl = ($redirRaw === '') ? null : $redirRaw;

        $this->merge([
            'external_id' => trim((string) ($payload['external_id'] ?? $this->input('external_id'))),
            'template_id' => trim((string) ($payload['template_id'] ?? $this->input('template_id'))),
            'callback_url' => $callbackUrl,   // ✅ normalized
            'redirect_url' => $redirectUrl,   // ✅ normalized
            'expired_in_days' => $normalizedDays,
            'email_to' => strtolower(trim((string) ($payload['email_to'] ?? $this->input('email_to')))),
        ]);
    }


    /**
     * Aturan validasi
     */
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


    /**
     * Custom pesan error
     */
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

    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            // Ambil body mentah yang dikirim klien (tidak terpengaruh merge/atribut server)
            $raw = $this->getContent(); // raw HTTP body
            $clientPayload = json_decode($raw ?: '[]', true);

            // Jika bukan JSON (mis. form-data), fallback ke input body saja (tanpa query)
            if (!is_array($clientPayload)) {
                $clientPayload = $this->request->all(); // POST body bag (bukan $this->all())
            }

            $clientKeys = collect(array_keys($clientPayload));

            // Hanya field yang memang boleh dikirim klien
            $allowed = collect([
                'external_id',
                'template_id',
                'callback_url',
                'redirect_url',
                'expired_in_days',
                'email_to',
            ]);

            $unknown = $clientKeys->diff($allowed);

            if ($unknown->isNotEmpty()) {
                foreach ($unknown as $key) {
                    $v->errors()->add($key, 'Field ini tidak diizinkan.');
                }
            }
        });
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