<?php

namespace App\Helpers;

class PhoneHelper
{
  /**
   * Normalize phone number to international numeric string without plus sign.
   * Accepts inputs like:
   *  - "+6281234" -> "6281234"
   *  - "081234"   -> "6281234"
   *  - "6281234"  -> "6281234"
   *
   * Returns null when cannot normalize.
   *
   * @param string|null $raw
   * @return string|null
   */
  public static function normalizeInternational(?string $raw): ?string
  {
    if ($raw === null) {
      return null;
    }

    // trim spaces and remove common separators
    $s = trim((string) $raw);
    if ($s === '') {
      return null;
    }

    // remove everything except digits and plus
    $s = preg_replace('/[^0-9+]/', '', $s);

    if ($s === '') {
      return null;
    }

    // if starts with '+', remove it
    if (str_starts_with($s, '+')) {
      $s = ltrim($s, '+');
    }

    // if starts with '0' -> assume local Indonesian
    if (str_starts_with($s, '0')) {
      $s = '62' . substr($s, 1);
    }

    // ensure final string is digits only
    $s = preg_replace('/[^0-9]/', '', $s);

    return $s === '' ? null : $s;
  }

  /**
   * Heuristic validation for Indonesia numbers (62...).
   */
  public static function looksLikeIndonesiaNumber(?string $raw): bool
  {
    $n = self::normalizeInternational($raw);
    if ($n === null)
      return false;

    // minimal length and pattern check
    return preg_match('/^62[0-9]{7,14}$/', $n) === 1;
  }
}
