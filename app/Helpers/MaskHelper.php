<?php

namespace App\Helpers;

class MaskHelper
{
    // Tambahkan salt separator
    private const SALT_SEPARATOR = '|';

    // Encode dengan random salt
    public static function encodeQnrId(string $qnrId): string
    {
        $salt = bin2hex(random_bytes(4)); // misalnya "9a2c4f8d"
        $data = $qnrId . self::SALT_SEPARATOR . $salt;
        return base64_encode($data);
    }

    // Decode hanya ambil bagian qnr_id
    public static function decodeQnrId(string $encoded): string|bool
    {
        $decoded = base64_decode($encoded);
        if (!$decoded)
            return false;

        $parts = explode(self::SALT_SEPARATOR, $decoded);
        return $parts[0] ?? false;
    }
}
