<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use App\Helpers\PhoneHelper;

class BrokerCreateTemplateRequest extends FormRequest
{
    // default maksimal hari (bisa override via config/questionnaire.php or env)
    public const DEFAULT_MAX_DAYS = 365;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sanitasi & normalisasi ringan:
     * - Trim semua string
     * - "" -> null untuk field nullable (callback_url, redirect_url)
     * - expired_in_days: cast ke int jika numeric
     * - mapping backward-compatibility for email_to / send_email
     * - normalisasi contact_whatsapp via PhoneHelper
     */
    protected function prepareForValidation(): void
    {
        // Ambil seluruh payload
        $payload = $this->all();

        // Trim seluruh string (deep)
        array_walk_recursive($payload, function (&$v) {
            if (is_string($v)) {
                $v = trim($v);
            }
        });

        // expired_in_days: normalisasi ke int kalau numeric
        $rawDays = Arr::get($payload, 'expired_in_days', $this->input('expired_in_days'));
        $normalizedDays = null;
        if ($rawDays !== '' && $rawDays !== null) {
            $normalizedDays = is_numeric($rawDays) ? (int) $rawDays : $rawDays;
        }

        // URL kosong -> null
        $callbackUrl = trim((string) (Arr::get($payload, 'callback_url', $this->input('callback_url')) ?? ''));
        $redirectUrl = trim((string) (Arr::get($payload, 'redirect_url', $this->input('redirect_url')) ?? ''));

        // optional fields from form
        $questionnaireName = trim((string) (Arr::get($payload, 'questionnaire_name', $this->input('questionnaire_name')) ?? ''));
        $questionnaireDescription = trim((string) (Arr::get($payload, 'questionnaire_description', $this->input('questionnaire_description')) ?? ''));

        // send_email may be passed as boolean or "on"/"1"
        $sendEmailRaw = Arr::get($payload, 'send_email', $this->input('send_email'));
        $sendEmail = null;
        if ($sendEmailRaw !== null && $sendEmailRaw !== '') {
            // normalize to boolean
            $sendEmail = filter_var($sendEmailRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            // if filter_var returned null (unknown), fall back to truthy check
            if ($sendEmail === null) {
                $sendEmail = in_array($sendEmailRaw, ['1', 'true', 1, true], true);
            }
        }

        // Merge existing core fields first (keeping original behavior)
        $this->merge([
            'external_id' => (string) (Arr::get($payload, 'external_id', $this->input('external_id')) ?? ''),
            'template_id' => (string) (Arr::get($payload, 'template_id', $this->input('template_id')) ?? ''),
            'questionnaire_name' => $questionnaireName === '' ? null : $questionnaireName,
            'questionnaire_description' => $questionnaireDescription === '' ? null : $questionnaireDescription,
            'callback_url' => $callbackUrl === '' ? null : $callbackUrl,
            'redirect_url' => $redirectUrl === '' ? null : $redirectUrl,
            'expired_in_days' => $normalizedDays,
            'email_to' => strtolower((string) (Arr::get($payload, 'email_to', $this->input('email_to')) ?? '')),
            'send_email' => $sendEmail,
        ]);

        // -------------------------
        // Tambahan: delivery fields
        // -------------------------

        // Delivery method: prioritize explicit delivery_method; fallback to send_email (backward compat)
        $deliveryMethod = $this->input('delivery_method', null);
        if ($deliveryMethod === null) {
            $sendEmailRaw2 = $this->input('send_email', null);
            if ($sendEmailRaw2 !== null) {
                $bool = filter_var($sendEmailRaw2, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($bool === null) {
                    $bool = in_array($sendEmailRaw2, ['1', 'true', 1, true], true);
                }
                $deliveryMethod = $bool ? 'email' : null;
            }
        }

        // contact_email: prefer contact_email, fallback to email_to
        $contactEmail = $this->input('contact_email', null);
        if (empty($contactEmail) && $this->filled('email_to')) {
            $contactEmail = strtolower((string) $this->input('email_to'));
        }

        // contact_whatsapp normalization
        $rawWhatsapp = $this->input('contact_whatsapp', null);
        $normalizedWhatsapp = null;
        if ($rawWhatsapp !== null && $rawWhatsapp !== '') {
            $normalizedWhatsapp = PhoneHelper::normalizeInternational((string) $rawWhatsapp);
        }

        // recipient_name normalization
        $recipientName = $this->input('recipient_name', null);
        if (is_string($recipientName)) {
            $recipientName = trim($recipientName) === '' ? null : trim($recipientName);
        }

        // Merge delivery fields (without touching previously merged core fields)
        $this->merge([
            'delivery_method' => $deliveryMethod ?? $this->input('delivery_method', 'email'),
            'contact_email' => $contactEmail === '' ? null : $contactEmail,
            'contact_whatsapp' => $normalizedWhatsapp === '' ? null : $normalizedWhatsapp,
            'recipient_name' => $recipientName ?? null,
        ]);
    }

    public function rules(): array
    {
        $maxDays = (int) (config('questionnaire.max_expire_days', env('QUESTIONNAIRE_MAX_EXPIRE_DAYS', self::DEFAULT_MAX_DAYS)));

        return [
            'external_id' => ['bail', 'required', 'string'],
            'template_id' => ['bail', 'required', 'string', 'exists:questionnaires,questionnaire_id'],

            // fields from the Filament form
            'questionnaire_name' => ['bail', 'required', 'string', 'max:400'],
            'questionnaire_description' => ['bail', 'required', 'string', 'max:400'],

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

            // legacy email fields (ke-keep untuk backward compat)
            'email_to' => ['nullable', 'email:rfc,dns', 'max:255'],
            'send_email' => ['nullable', 'boolean'],

            // -------------------------
            // Delivery related rules
            // -------------------------
            'delivery_method' => ['bail', 'required', 'string', 'in:email,whatsapp'],
            'contact_email' => [
                'bail',
                'nullable',
                'email:rfc,dns',
                'max:255',
                // required when delivery_method == email
                function (string $attribute, $value, \Closure $fail) {
                    $method = $this->input('delivery_method');
                    if ($method === 'email' && (empty($value) && empty($this->input('email_to')))) {
                        $fail('Email penerima wajib diisi ketika opsi kirim adalah Email.');
                    }
                },
            ],
            'contact_whatsapp' => [
                'bail',
                'nullable',
                'string',
                // required when delivery_method == whatsapp
                function (string $attribute, $value, \Closure $fail) {
                    $method = $this->input('delivery_method');
                    if ($method === 'whatsapp') {
                        if (empty($value)) {
                            $fail('Nomor WhatsApp wajib diisi ketika opsi kirim adalah WhatsApp.');
                            return;
                        }
                        // simple heuristic validation
                        if (!PhoneHelper::looksLikeIndonesiaNumber($value) && !preg_match('/^[0-9]{6,20}$/', $value)) {
                            $fail('Nomor WhatsApp tidak valid. Gunakan format internasional, ex: 628123456789.');
                        }
                    }
                },
            ],
            'recipient_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Dapatkan input asli klien sebelum prepareForValidation (untuk deteksi quoted number).
     */
    protected function getOriginalInput(string $key)
    {
        $raw = $this->getContent();
        if ($raw === null || $raw === '') {
            // fallback ke request data (form-data / urlencoded)
            return $this->request->get($key);
        }

        $clientPayload = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($clientPayload) && array_key_exists($key, $clientPayload)) {
            return $clientPayload[$key];
        }

        return $this->request->get($key);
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
            'contact_email.email' => 'Email penerima tidak valid.',
            'contact_whatsapp.regex' => 'Nomor WhatsApp tidak valid.',
            'questionnaire_name.required' => 'Questionnaire Name wajib diisi.',
            'questionnaire_description.required' => 'Questionnaire Description wajib diisi.',
            'delivery_method.in' => 'Metode pengiriman tidak valid. Pilih email atau whatsapp.',
        ];
    }

    public function attributes(): array
    {
        return [
            'expired_in_days' => 'Masa berlaku (hari)',
            'contact_whatsapp' => 'Nomor WhatsApp',
            'contact_email' => 'Email penerima',
        ];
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

            // Daftar field yang diizinkan (sesuaikan jika ada perubahan)
            $allowed = collect([
                'external_id',
                'template_id',
                'questionnaire_name',
                'questionnaire_description',
                'callback_url',
                'redirect_url',
                'expired_in_days',
                // delivery related
                'delivery_method',
                'contact_email',
                'contact_whatsapp',
                'recipient_name',
                // backward compat
                'email_to',
                'send_email',
                // internal / payload
                'questionnaire_json',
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

    /**
     * Helper publik untuk menghitung expired_at dari expired_in_days.
     * Gunakan di controller: $request->getExpiredAt();
     *
     * @param  string|null  $format  jika diberikan, kembalikan string format tersebut
     * @return \Carbon\Carbon|string
     */
    public function getExpiredAt(?string $format = null)
    {
        $days = $this->input('expired_in_days', null);
        $days = is_numeric($days) ? (int) $days : null;

        $expired = now()->addDays($days ?? 0);

        return $format ? $expired->format($format) : $expired;
    }
}
