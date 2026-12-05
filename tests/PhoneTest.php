<?php

declare(strict_types=1);

namespace KolaySms\Tests;

use KolaySms\Phone;
use PHPUnit\Framework\TestCase;

final class PhoneTest extends TestCase
{
    /**
     * @dataProvider validProvider
     *
     * @param mixed $input
     */
    public function testNormalizeValid($input, string $expected): void
    {
        self::assertSame($expected, Phone::normalize($input));
    }

    /**
     * @return array<string, array{0:mixed,1:string}>
     */
    public function validProvider(): array
    {
        return [
            'leading zero' => ['0532 123 45 67', '905321234567'],
            'plus 90' => ['+90 532 123 45 67', '905321234567'],
            '00 prefix' => ['0090 532 123 45 67', '905321234567'],
            'national 10' => ['532-123-4567', '905321234567'],
            'already normal' => ['905321234567', '905321234567'],
            'integer-like string' => ['5321234567', '905321234567'],
        ];
    }

    /**
     * @dataProvider invalidProvider
     *
     * @param mixed $input
     */
    public function testNormalizeInvalid($input): void
    {
        self::assertSame('', Phone::normalize($input));
        self::assertFalse(Phone::isValid($input));
    }

    /**
     * @return array<string, array{0:mixed}>
     */
    public function invalidProvider(): array
    {
        return [
            'empty' => [''],
            'landline istanbul' => ['0212 123 45 67'],
            'too short' => ['53212345'],
            'foreign' => ['+44 7700 900123'],
            'letters' => ['not a phone'],
            'null' => [null],
            'array' => [['05321234567']],
            'bool' => [true],
        ];
    }

    public function testIsValid(): void
    {
        self::assertTrue(Phone::isValid('0532 123 45 67'));
        self::assertFalse(Phone::isValid('0212 123 45 67'));
    }

    public function testMask(): void
    {
        self::assertSame('90532****567', Phone::mask('905321234567'));
        self::assertSame('bad', Phone::mask('bad'));
    }
}
