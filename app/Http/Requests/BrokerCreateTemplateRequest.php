<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Arr;

class BrokerCreateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitasi & normalisasi ringan:
     * - Trim semua string
     * - "" -> null untuk field nullable (callback_url, redirect_url)
     * - expired_in_days: cast ke int jika numeric (biar controller tinggal pakai int)
     */
    protected function prepareForValidation(): void
    {
        // Trim seluruh string (deep)
        $payload = $this->all();
        array_walk_recursive($payload, function (&$v) {
            if (is_string($v)) {
                $v = trim($v);
            }
        });

        // expired_in_days
        $rawDays = Arr::get($payload, 'expired_in_days', $this->input('expired_in_days'));
        $normalizedDays = null;
        if ($rawDays !== '' && $rawDays !== null) {
            // kalau numeric, cast ke int; kalau bukan numeric, biarkan (biar rules menolak)
            $normalizedDays = is_numeric($rawDays) ? (int) $rawDays : $rawDays;
        }

        // URL kosong -> null (agar lolos nullable|url)
        $callbackUrl = trim((string) ($payload['callback_url'] ?? $this->input('callback_url')));
        $redirectUrl = trim((string) ($payload['redirect_url'] ?? $this->input('redirect_url')));

        $this->merge([
            'external_id'     => (string) ($payload['external_id'] ?? $this->input('external_id')),
            'template_id'     => (string) ($payload['template_id'] ?? $this->input('template_id')),
            'callback_url'    => $callbackUrl === '' ? null : $callbackUrl,
            'redirect_url'    => $redirectUrl === '' ? null : $redirectUrl,
            'expired_in_days' => $normalizedDays,
            'email_to'        => strtolower((string) ($payload['email_to'] ?? $this->input('email_to'))),
        ]);
    }

    public function rules(): array
    {
        // Bisa diatur di .env: QUESTIONNAIRE_MAX_EXPIRE_DAYS=365
        $maxDays = (int) (config('questionnaire.max_expire_days', env('QUESTIONNAIRE_MAX_EXPIRE_DAYS', 365)));

        return [
            'external_id'  => ['bail', 'required', 'string'],
            'template_id'  => ['bail', 'required', 'string', 'exists:questionnaires,questionnaire_id'],

            'callback_url' => ['bail', 'nullable', 'url'],
            'redirect_url' => ['bail', 'nullable', 'url'],

            'expired_in_days' => [
                'bail',
                'required',
                'integer',     // setelah prepare, sudah int kalau numeric
                'min:1',
                "max:{$maxDays}",
                // Tolak kalau klien mengirim number sebagai STRING saat Content-Type JSON
                function (string $attribute, $value, \Closure $fail) {
                    $contentType = (string) request()->header('Content-Type', '');
                    $isJson = str_contains($contentType, 'application/json');

                    // Jika request JSON murni, nilai number harus dikirim sebagai number literal (tanpa kutip)
                    if ($isJson && is_string($this->getOriginalInput($attribute))) {
                        $fail('Masa berlaku (hari) harus dikirim sebagai number JSON tanpa tanda kutip, contoh: 10.');
                    }
                },
            ],

            'email_to' => ['bail', 'required', 'email:rfc,dns', 'max:255'],
        ];
    }

    /**
     * Dapatkan input asli klien sebelum prepareForValidation (untuk deteksi quoted number).
     */
    protected function getOriginalInput(string $key)
    {
        // Raw body (JSON) → deteksi tipe asli
        $raw = $this->getContent();
        $clientPayload = json_decode($raw ?: '[]', true);
        if (is_array($clientPayload) && array_key_exists($key, $clientPayload)) {
            return $clientPayload[$key];
        }

        // Fallback: form-data/x-www-form-urlencoded (semua string)
        return $this->request->get($key);
    }

    public function messages(): array
    {
        return [
            'expired_in_days.required' => 'Masa berlaku (hari) wajib diisi.',
            'expired_in_days.integer'  => 'Masa berlaku (hari) harus berupa angka bulat.',
            'expired_in_days.min'      => 'Masa berlaku (hari) minimal 1 (tidak boleh 0).',
            'expired_in_days.max'      => 'Masa berlaku (hari) maksimal :max hari.',
            'template_id.exists'       => 'Template ID tidak ditemukan.',
            'callback_url.url'         => 'Callback URL tidak valid.',
            'redirect_url.url'         => 'Redirect URL tidak valid.',
            'email_to.email'           => 'Email tujuan tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return ['expired_in_days' => 'Masa berlaku (hari)'];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            // Ambil payload asli dari klien (tanpa merge)
            $raw = $this->getContent();
            $clientPayload = json_decode($raw ?: '[]', true);

            if (!is_array($clientPayload)) {
                // fallback untuk form-data/x-www-form-urlencoded
                $clientPayload = $this->request->all();
            }

            $clientKeys = collect(array_keys($clientPayload));

            // Daftar field yang diizinkan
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
                'code'   => 422,
                'status' => 'fail',
                'message'=> 'Validasi gagal',
            ],
            'errors' => $validator->errors(),
        ], 422));
    }
}