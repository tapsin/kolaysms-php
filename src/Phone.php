<?php

declare(strict_types=1);

namespace KolaySms;

/**
 * Normalise and validate Turkish mobile numbers to 905XXXXXXXXX.
 */
final class Phone
{
    /**
     * Normalise a phone number to the 905XXXXXXXXX format.
     *
     * Accepts inputs such as "0532 123 45 67", "+90 532 123 45 67",
     * "0090 532 123 45 67", "532-123-4567" and "905321234567".
     *
     * @param mixed $input Raw phone number.
     */
    public static function normalize($input): string
    {
        if (!is_scalar($input) || is_bool($input)) {
            return '';
        }

        $digits = preg_replace('/\D+/', '', (string) $input);
        if (!is_string($digits) || '' === $digits) {
            return '';
        }

        if (0 === strpos($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (12 === strlen($digits) && 0 === strpos($digits, '90')) {
            $national = substr($digits, 2);
        } elseif (11 === strlen($digits) && 0 === strpos($digits, '0')) {
            $national = substr($digits, 1);
        } elseif (10 === strlen($digits)) {
            $national = $digits;
        } else {
            return '';
        }

        if (1 !== preg_match('/^5\d{9}$/', $national)) {
            return '';
        }

        return '90' . $national;
    }

    /**
     * @param mixed $input Raw phone number.
     */
    public static function isValid($input): bool
    {
        return '' !== self::normalize($input);
    }

    /**
     * Mask the middle of a normalised number, e.g. 90532****567.
     */
    public static function mask(string $normalized): string
    {
        if (1 !== preg_match('/^\d{12}$/', $normalized)) {
            return $normalized;
        }

        return substr($normalized, 0, 5) . '****' . substr($normalized, 9);
    }
}
