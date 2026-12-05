<?php

declare(strict_types=1);

namespace KolaySms;

/**
 * Transliterate Turkish letters to ASCII.
 */
final class Transliterator
{
    /**
     * Replace Turkish (and only those) letters with ASCII equivalents.
     *
     * Uses strtr with a UTF-8-safe table. No iconv.
     */
    public static function toAscii(string $text): string
    {
        $table = [
            'ç' => 'c',
            'Ç' => 'C',
            'ğ' => 'g',
            'Ğ' => 'G',
            'ı' => 'i',
            'İ' => 'I',
            'ö' => 'o',
            'Ö' => 'O',
            'ş' => 's',
            'Ş' => 'S',
            'ü' => 'u',
            'Ü' => 'U',
        ];

        return strtr($text, $table);
    }
}
