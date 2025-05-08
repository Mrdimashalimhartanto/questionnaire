<?php

namespace App\Helpers;

class MaskHelper
{
    // Encrypt pakai AES sama dengan CryptoJS
    public static function encodeQnrId(string $qnrId): string
    {
        $key = env('AES_SECRET_KEY'); // 32 karakter
        $iv = env('AES_SECRET_IV');  // 16 karakter

        $encrypted = openssl_encrypt(
            $qnrId,
            'AES-256-CBC',
            $key,
            OPENSSL_RAW_DATA,
            $iv
        );

        return str_replace(['+', '/'], ['_', '-'], base64_encode($encrypted));
    }

    public static function decodeQnrId(string $encrypted): ?string
    {
        $key = env('AES_SECRET_KEY');
        $iv = env('AES_SECRET_IV');

        $encrypted = str_replace(['_', '-'], ['+', '/'], $encrypted);
        $encrypted = base64_decode($encrypted);

        if (!$encrypted)
            return null;

        return openssl_decrypt(
            $encrypted,
            'AES-256-CBC',
            $key,
            OPENSSL_RAW_DATA,
            $iv
        ) ?: null;
    }
}
