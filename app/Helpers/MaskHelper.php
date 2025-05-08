<?php

namespace App\Helpers;

class MaskHelper
{
    public static function encodeQnrId(string $qnrId): string
    {
        $key = env('AES_SECRET_KEY');
        $iv = env('AES_SECRET_IV');

        if (strlen($key) !== 32 || strlen($iv) !== 16) {
            throw new \Exception("Key harus 32 char & IV harus 16 char");
        }

        $encrypted = openssl_encrypt(
            $qnrId,
            'aes-256-cbc',
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );

        // Encode base64 + ubah jadi safe URL
        return rtrim(strtr(base64_encode($encrypted), '+/', '_-'), '=');
    }

    public static function decodeQnrId(string $encoded): ?string
    {
        $key = env('AES_SECRET_KEY');
        $iv = env('AES_SECRET_IV');

        if (strlen($key) !== 32 || strlen($iv) !== 16) {
            throw new \Exception("Key harus 32 char & IV harus 16 char");
        }

        // Revert URL-safe base64 ke base64 standar
        $base64 = strtr($encoded, '_-', '+/');
        $base64 = str_pad($base64, strlen($base64) % 4 === 0 ? strlen($base64) : strlen($base64) + 4 - strlen($base64) % 4, '=', STR_PAD_RIGHT);

        $decoded = base64_decode($base64, true);
        if ($decoded === false) {
            return null;
        }

        $decrypted = openssl_decrypt(
            $decoded,
            'aes-256-cbc',
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );

        return $decrypted ?: null;
    }
}
