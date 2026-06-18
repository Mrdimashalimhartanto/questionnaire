<?php

namespace App\Support;

use Illuminate\Contracts\Support\Arrayable;

class ApiJsonFieldEncoder
{
    private const JSON_KEYS = [
        'questionnaire_json',
        'answers_json',
        'survey_answer',
    ];

    public function encode(mixed $data): mixed
    {
        if ($data instanceof Arrayable) {
            $data = $data->toArray();
        } elseif (is_object($data) && method_exists($data, 'toArray')) {
            $data = $data->toArray();
        }

        if (! is_array($data)) {
            return $data;
        }

        $encoded = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isJsonFieldKey($key)) {
                $encoded[$key] = $this->toJsonString($value);
                continue;
            }

            $encoded[$key] = $this->encode($value);
        }

        return $encoded;
    }

    protected function isJsonFieldKey(string $key): bool
    {
        return in_array($key, self::JSON_KEYS, true) || str_ends_with($key, '_json');
    }

    protected function toJsonString(mixed $value): string
    {
        if ($value instanceof Arrayable) {
            $value = $value->toArray();
        } elseif (is_object($value) && method_exists($value, 'toArray')) {
            $value = $value->toArray();
        }

        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        }

        if (! is_string($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        }

        $trimmed = ltrim($value);

        if ($trimmed !== '' && in_array($trimmed[0], ['{', '['], true)) {
            return $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }
}
