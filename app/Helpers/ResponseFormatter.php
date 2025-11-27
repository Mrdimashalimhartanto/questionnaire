<?php

namespace App\Helpers;

/**
 * Format response (Upgraded for Questionnaire + Health Endpoint)
 */
class ResponseFormatter
{
    /**
     * Base response template
     */
    protected static function base(): array
    {
        return [
            'meta' => [
                'code' => 200,
                'status' => 'success',
                'message' => null,
                'error_code' => null,   // tambahan khusus health + questionnaire errors
            ],
            'data' => null,
            'errors' => null,        // detail error (opsional)
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * SUCCESS RESPONSE
     * Tetap kompatibel dengan method lama.
     */
    public static function success($data = null, $message = null, int $code = 200)
    {
        $response = self::base();
        $response['meta']['code'] = $code;
        $response['meta']['status'] = 'success';
        $response['meta']['message'] = $message;
        $response['data'] = $data;

        return response()->json($response, $response['meta']['code']);
    }

    /**
     * GENERAL ERROR RESPONSE
     * Sudah diperluas supaya bisa dipakai untuk HEALTH endpoint.
     */
    public static function error(
        $data = null,
        $message = null,
        int $code = 400,
        ?string $errorCode = null,
        $errors = null
    ) {
        $response = self::base();
        $response['meta']['status'] = 'error';
        $response['meta']['code'] = $code;
        $response['meta']['message'] = $message;
        $response['meta']['error_code'] = $errorCode;

        $response['data'] = $data;
        $response['errors'] = $errors;

        return response()->json($response, $response['meta']['code']);
    }

    /**
     * INVALID USER (legacy)
     */
    public static function invaliduser($data = null, $message = null, $code = 401)
    {
        return self::error(
            data: $data,
            message: $message ?? 'User tidak valid atau tidak memiliki akses.',
            code: $code,
            errorCode: 'UNAUTHORIZED'
        );
    }

    /**
     * VALIDATION ERROR
     */
    public static function validationError(array $errors, string $message = 'Data tidak valid.')
    {
        return self::error(
            data: null,
            message: $message,
            code: 422,
            errorCode: 'VALIDATION_FAILED',
            errors: $errors
        );
    }

    /**
     * NOT FOUND
     */
    public static function notFound(string $message = 'Data tidak ditemukan.', $data = null)
    {
        return self::error(
            data: $data,
            message: $message,
            code: 404,
            errorCode: 'NOT_FOUND'
        );
    }

    /**
     * UNAUTHORIZED
     */
    public static function unauthorized(string $message = 'Tidak memiliki akses.', $data = null)
    {
        return self::error(
            data: $data,
            message: $message,
            code: 401,
            errorCode: 'UNAUTHORIZED'
        );
    }

    /**
     * FORBIDDEN
     */
    public static function forbidden(string $message = 'Akses ditolak.', $data = null)
    {
        return self::error(
            data: $data,
            message: $message,
            code: 403,
            errorCode: 'FORBIDDEN'
        );
    }

    /**
     * INTERNAL SERVER ERROR
     */
    public static function internalError(string $message = 'Terjadi kesalahan pada server.', $details = null)
    {
        return self::error(
            data: null,
            message: $message,
            code: 500,
            errorCode: 'INTERNAL_ERROR', // penanda kalo ini error server bukan client
            errors: $details
        );
    }

    /**
     * CUSTOM ERROR (untuk HealthCheck, OCR, PDF, Broker API)
     *
     * Example:
     * ResponseFormatter::customError('DB_DOWN', 'Database gagal diakses', 500);
     */
    public static function customError(
        string $errorCode,
        string $message,
        int $httpCode = 400,
        $data = null,
        $errors = null
    ) {
        return self::error(
            data: $data,
            message: $message,
            code: $httpCode,
            errorCode: $errorCode,
            errors: $errors
        );
    }
}
