<?php

declare(strict_types=1);

namespace KolaySms\Tests\Otp;

use KolaySms\Client;
use KolaySms\Otp\MemoryStorage;
use KolaySms\Otp\OtpService;
use KolaySms\Otp\Psr16Storage;
use KolaySms\Tests\ArrayCache;
use KolaySms\Tests\FakeTransport;
use PHPUnit\Framework\TestCase;

final class OtpServiceTest extends TestCase
{
    /** @var int */
    private $now = 1_700_000_000;

    private function service(FakeTransport $transport, $storage = null, array $options = []): OtpService
    {
        $client = new Client('t', ['ascii_mode' => false], $transport);
        $defaults = [
            'secret' => 'unit-test-secret',
            'expiry' => 300,
            'cooldown' => 60,
            'max_sends' => 3,
            'max_attempts' => 3,
            'clock' => function (): int {
                return $this->now;
            },
            'random_int' => static function (): int {
                return 123456;
            },
        ];

        return new OtpService($client, $storage ?: new MemoryStorage(function (): int {
            return $this->now;
        }), array_merge($defaults, $options));
    }

    public function testSendAndVerifyHappyPath(): void
    {
        $transport = new FakeTransport();
        $otp = $this->service($transport);
        $sent = $otp->sendCode('0532 123 45 67', 'login', 'sess-1');

        self::assertTrue($sent->isSuccess());
        self::assertSame('905321234567', $transport->lastFields()['numara']);
        self::assertStringContainsString('123456', $transport->lastFields()['mesaj']);

        $json = json_encode($sent);
        self::assertIsString($json);
        self::assertStringNotContainsString('123456', $json);

        $wrong = $otp->verifyCode('05321234567', 'login', '000000', 'sess-1');
        self::assertFalse($wrong->isValid());
        self::assertSame('wrong_code', $wrong->getErrorCode());

        $ok = $otp->verifyCode('05321234567', 'login', '123456', 'sess-1');
        self::assertTrue($ok->isValid());

        $reuse = $otp->verifyCode('05321234567', 'login', '123456', 'sess-1');
        self::assertFalse($reuse->isValid());
        self::assertSame('not_found', $reuse->getErrorCode());
    }

    public function testCooldownAndHourlyCap(): void
    {
        $transport = new FakeTransport();
        $otp = $this->service($transport, null, ['cooldown' => 60, 'max_sends' => 2]);

        self::assertTrue($otp->sendCode('905321234567', 'login')->isSuccess());
        $again = $otp->sendCode('905321234567', 'login');
        self::assertFalse($again->isSuccess());
        self::assertSame('cooldown', $again->getErrorCode());
        self::assertSame(60, $again->getRetryAfter());

        $this->now += 61;
        self::assertTrue($otp->sendCode('905321234567', 'login')->isSuccess());
        $this->now += 61;
        $capped = $otp->sendCode('905321234567', 'login');
        self::assertFalse($capped->isSuccess());
        self::assertSame('max_sends', $capped->getErrorCode());
    }

    public function testExpiryAndMaxAttempts(): void
    {
        $transport = new FakeTransport();
        $otp = $this->service($transport, null, ['max_attempts' => 2, 'expiry' => 120, 'cooldown' => 0]);
        self::assertTrue($otp->sendCode('905321234567', 'p')->isSuccess());

        $this->now += 121;
        $expired = $otp->verifyCode('905321234567', 'p', '123456');
        self::assertSame('expired', $expired->getErrorCode());

        self::assertTrue($otp->sendCode('905321234567', 'p')->isSuccess());
        self::assertSame('wrong_code', $otp->verifyCode('905321234567', 'p', '000000')->getErrorCode());
        self::assertSame('max_attempts', $otp->verifyCode('905321234567', 'p', '000001')->getErrorCode());
        self::assertSame('not_found', $otp->verifyCode('905321234567', 'p', '123456')->getErrorCode());
    }

    public function testInvalidPhoneAndMissingSecret(): void
    {
        $transport = new FakeTransport();
        $otp = $this->service($transport);
        self::assertSame('invalid_phone', $otp->sendCode('0212 123 45 67')->getErrorCode());

        $noSecret = $this->service($transport, null, ['secret' => '']);
        self::assertSame('no_secret', $noSecret->sendCode('905321234567')->getErrorCode());
    }

    public function testPsr16StorageAdapter(): void
    {
        $transport = new FakeTransport();
        $otp = $this->service($transport, new Psr16Storage(new ArrayCache()), ['cooldown' => 0]);
        self::assertTrue($otp->sendCode('905399988877', 'profile')->isSuccess());
        self::assertTrue($otp->verifyCode('905399988877', 'profile', '123456')->isValid());
    }

    public function testPlaintextCodeIsNotKeptInMemoryStorage(): void
    {
        $transport = new FakeTransport();
        $storage = new MemoryStorage(function (): int {
            return $this->now;
        });
        $otp = $this->service($transport, $storage, ['cooldown' => 0]);
        self::assertTrue($otp->sendCode('905321234567', 'login', 'x')->isSuccess());

        $ref = new \ReflectionProperty($storage, 'items');
        $ref->setAccessible(true);
        $dump = json_encode($ref->getValue($storage));
        self::assertIsString($dump);
        self::assertStringNotContainsString('123456', $dump);
        self::assertStringContainsString('hash', $dump);
    }
}
