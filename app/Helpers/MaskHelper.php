<?php

namespace App\Helpers;

class MaskHelper
{
    // Encrypt pakai AES sama dengan CryptoJS
    public static function encodeQnrId(string $qnrId): string
    {
        $key = env('QNR_ENCRYPT_KEY');
        $iv = substr(md5($key), 0, 16);
        return base64_encode(openssl_encrypt($qnrId, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv));
    }


    // Decrypt dari CryptoJS AES
    public static function decodeQnrId(string $encoded): string|bool
    {
        $key = env('QNR_ENCRYPT_KEY');
        $iv = substr(md5($key), 0, 16);
        $decoded = base64_decode($encoded);
        if (!$decoded)
            return false;

        return openssl_decrypt($decoded, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    }

}
