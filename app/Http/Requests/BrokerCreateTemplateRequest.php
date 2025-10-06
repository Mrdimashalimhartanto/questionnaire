<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class BrokerCreateTemplateRequest extends FormRequest
{
    // default maksimal hari (bisa override via config/questionnaire.php or env)
    public const DEFAULT_MAX_DAYS = 365;

    public function authorize(): bool
    {
        return true;
    }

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
            $sendEmail = filter_var($sendEmailRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($sendEmail === null) {
                $sendEmail = in_array($sendEmailRaw, ['1', 'true', 1, true], true);
            }
        }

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

        $contactEmail = $this->input('contact_email', null);
        if (empty($contactEmail) && $this->filled('email_to')) {
            $contactEmail = strtolower((string) $this->input('email_to'));
        }

        $recipientName = $this->input('recipient_name', null);
        if (is_string($recipientName)) {
            $recipientName = trim($recipientName) === '' ? null : trim($recipientName);
        }

        $this->merge([
            'delivery_method' => $deliveryMethod ?? $this->input('delivery_method', 'email'),
            'contact_email' => $contactEmail === '' ? null : $contactEmail,
            'recipient_name' => $recipientName ?? null,
        ]);
    }

    public function rules(): array
    {
        $maxDays = (int) (config('questionnaire.max_expire_days', env('QUESTIONNAIRE_MAX_EXPIRE_DAYS', self::DEFAULT_MAX_DAYS)));

        return [
            'external_id' => ['bail', 'required', 'string'],
            'template_id' => ['bail', 'required', 'string', 'exists:questionnaires,questionnaire_id'],
            'questionnaire_name' => ['bail', 'required', 'string', 'max:400'],
            'questionnaire_description' => ['bail', 'required', 'string', 'max:400'],
            'callback_url' => ['bail', 'nullable', 'url'],
            'redirect_url' => ['bail', 'nullable', 'url'],
            'expired_in_days' => [
                'bail',
                'required',
                'integer',
                'min:1',
                "max:{$maxDays}",
                function (string $attribute, $value, \Closure $fail) {
                    $contentType = (string) request()->header('Content-Type', '');
                    $isJson = str_contains($contentType, 'application/json');
                    if ($isJson && is_string($this->getOriginalInput($attribute))) {
                        $fail('Masa berlaku (hari) harus dikirim sebagai number JSON tanpa tanda kutip, contoh: 10.');
                    }
                },
            ],
            'email_to' => ['nullable', 'email:rfc,dns', 'max:255'],
            'send_email' => ['nullable', 'boolean'],
            'delivery_method' => ['bail', 'required', 'string', 'in:email,whatsapp'],
            'contact_email' => [
                'bail',
                'nullable',
                'email:rfc,dns',
                'max:255',
                function (string $attribute, $value, \Closure $fail) {
                    $method = $this->input('delivery_method');
                    if ($method === 'email' && (empty($value) && empty($this->input('email_to')))) {
                        $fail('Email penerima wajib diisi ketika opsi kirim adalah Email.');
                    }
                },
            ],
        ];
    }

    protected function getOriginalInput(string $key)
    {
        $raw = $this->getContent();
        if ($raw === null || $raw === '') {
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
            'questionnaire_name.required' => 'Questionnaire Name wajib diisi.',
            'questionnaire_description.required' => 'Questionnaire Description wajib diisi.',
            'delivery_method.in' => 'Metode pengiriman tidak valid. Pilih email atau whatsapp.',
        ];
    }

    public function attributes(): array
    {
        return [
            'expired_in_days' => 'Masa berlaku (hari)',
            'contact_email' => 'Email penerima',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            $raw = $this->getContent();
            $clientPayload = json_decode($raw ?: '[]', true);

            if (!is_array($clientPayload)) {
                $clientPayload = $this->request->all();
            }

            $clientKeys = collect(array_keys($clientPayload));

            $allowed = collect([
                'external_id',
                'template_id',
                'questionnaire_name',
                'questionnaire_description',
                'callback_url',
                'redirect_url',
                'expired_in_days',
                'delivery_method',
                'contact_email',
                'recipient_name',
                'email_to',
                'send_email',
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

    public function getExpiredAt(?string $format = null)
    {
        $days = $this->input('expired_in_days', null);

        $days = is_numeric($days) ? (int) $days : null;

        $expired = Carbon::now('Asia/Jakarta')->addDays($days ?? 0);

        return $format ? $expired->format($format) : $expired;
    }

    // -------------------------------
    // Method tambahan: kirim WhatsApp
    // -------------------------------
    /**
     * Kirim questionnaire via WhatsApp menggunakan UltraMsg
     *
     * @param string $to Nomor WhatsApp penerima (format internasional tanpa +, misal 628123456789)
     * @param string $link Link questionnaire
     * @param string|null $customMessage Pesan tambahan opsional
     * @return array Response UltraMsg
     */
    public function sendQuestionnaireWhatsapp(string $to, string $link, ?string $customMessage = null): array
    {
        $baseUrl = config('services.ultramsg.base_url');
        $instanceId = config('services.ultramsg.instance_id');
        $token = config('services.ultramsg.token');

        $message = $customMessage ?? "Halo! Silakan isi questionnaire berikut: $link";

        $url = "{$baseUrl}/{$instanceId}/messages/chat";

        $response = Http::post($url, [
            'token' => $token,
            'to' => $to,
            'body' => $message,
        ]);

        return $response->json();
    }
}
