<?php


namespace App\Helpers;


class PhoneHelper
{
  /**
   * Normalize phone number to international numeric string without plus sign.
   * Examples:
   * - "+6281234" -> "6281234"
   * - "081234" -> "6281234"
   * - "6281234" -> "6281234"
   *
   * UltraMsg commonly expects the number without the leading +.
   *
   * @param string $raw
   * @return string|null
   */
  public static function normalizeInternational(?string $raw): ?string
  {
    if ($raw === null) {
      return null;
    }


    // remove all chars except digits and plus
    $s = preg_replace('/[^0-9+]/', '', (string) $raw);


    if ($s === '') {
      return null;
    }


    // if starts with +, remove it
    if (str_starts_with($s, '+')) {
      $s = ltrim($s, '+');
    }


    // if starts with 0, assume Indonesian local number and convert to 62
    if (str_starts_with($s, '0')) {
      return '62' . substr($s, 1);
    }


    // otherwise assume it's already in international format (e.g. 628...)
    return $s;
  }


  /**
   * Quick validation for Indonesia-ish numbers: returns true if looks valid.
   * (This is a heuristic, not strict validation.)
   */
  public static function looksLikeIndonesiaNumber(?string $raw): bool
  {
    $n = self::normalizeInternational($raw);
    if ($n === null)
      return false;


    // minimal length check: country code 62 + at least 8 digits = 10
    return preg_match('/^62[0-9]{8,14}$/', $n) === 1;
  }
}