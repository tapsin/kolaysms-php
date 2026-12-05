<?php

declare(strict_types=1);

namespace KolaySms\Otp;

use KolaySms\Client;
use KolaySms\Exception\KolaySmsException;
use KolaySms\Phone;

/**
 * Send and verify hashed one-time codes over SMS.
 *
 * The plaintext code is never stored, logged, or returned. Comparison is
 * constant-time (hash_equals on an HMAC-SHA256 digest).
 */
final class OtpService
{
    /** @var Client */
    private $client;

    /** @var StorageInterface */
    private $storage;

    /** @var string */
    private $secret;

    /** @var int */
    private $expiry;

    /** @var int */
    private $cooldown;

    /** @var int */
    private $maxSends;

    /** @var int */
    private $maxAttempts;

    /** @var string */
    private $template;

    /** @var callable */
    private $clock;

    /** @var callable */
    private $randomInt;

    /**
     * @param array<string, mixed> $options secret (required for production), expiry, cooldown,
     *                                      max_sends, max_attempts, template, prefix, clock
     */
    public function __construct(Client $client, StorageInterface $storage, array $options = [])
    {
        $this->client = $client;
        $this->storage = $storage;
        $secret = isset($options['secret']) ? (string) $options['secret'] : '';
        $this->secret = $secret;
        $this->expiry = self::clamp(isset($options['expiry']) ? (int) $options['expiry'] : 300, 60, 1800);
        $this->cooldown = self::clamp(isset($options['cooldown']) ? (int) $options['cooldown'] : 60, 0, 600);
        $this->maxSends = self::clamp(isset($options['max_sends']) ? (int) $options['max_sends'] : 5, 1, 20);
        $this->maxAttempts = self::clamp(isset($options['max_attempts']) ? (int) $options['max_attempts'] : 5, 1, 10);
        $template = isset($options['template']) ? (string) $options['template'] : '';
        $this->template = '' !== $template
            ? $template
            : 'Your verification code is {code}. It is valid for {minutes} minutes.';
        $this->clock = isset($options['clock']) && is_callable($options['clock'])
            ? $options['clock']
            : static function (): int {
                return time();
            };
        $this->randomInt = isset($options['random_int']) && is_callable($options['random_int'])
            ? $options['random_int']
            : static function (int $min, int $max): int {
                return random_int($min, $max);
            };
    }

    /**
     * Generate a code, store only its hash, and send it via SMS.
     *
     * The result never contains the plaintext code.
     */
    public function sendCode(string $number, string $purpose = 'login', string $context = ''): OtpResult
    {
        $phone = Phone::normalize($number);
        if ('' === $phone) {
            return OtpResult::fail('invalid_phone');
        }
        if ('' === $this->secret) {
            return OtpResult::fail('no_secret');
        }

        $now = $this->now();
        $cooldownKey = $this->key($phone, $purpose, $context, 'cd');
        $hourlyKey = $this->key($phone, $purpose, $context, 'hr');
        $recordKey = $this->key($phone, $purpose, $context, 'otp');

        $cooldownUntil = (int) $this->storage->get($cooldownKey);
        if ($cooldownUntil > $now) {
            return OtpResult::fail('cooldown', $cooldownUntil - $now);
        }

        $sentCount = (int) $this->storage->get($hourlyKey);
        if ($sentCount >= $this->maxSends) {
            return OtpResult::fail('max_sends');
        }

        $code = sprintf('%06d', call_user_func($this->randomInt, 0, 999999));
        $minutes = (int) max(1, (int) ceil($this->expiry / 60));
        $message = strtr($this->template, [
            '{code}' => $code,
            '{minutes}' => (string) $minutes,
        ]);

        try {
            $sent = $this->client->send($phone, $message);
        } catch (KolaySmsException $exception) {
            return OtpResult::fail('send_failed');
        }

        if (!$sent->isSuccess()) {
            return OtpResult::fail('send_failed');
        }

        $this->storage->set($recordKey, [
            'hash' => $this->hash($code),
            'attempts' => 0,
            'expires' => $now + $this->expiry,
        ], $this->expiry + 60);

        if ($this->cooldown > 0) {
            $this->storage->set($cooldownKey, $now + $this->cooldown, $this->cooldown);
        }
        $this->storage->set($hourlyKey, $sentCount + 1, 3600);

        return OtpResult::ok();
    }

    /**
     * Verify a submitted code using a constant-time hash comparison.
     *
     * A correct code is single-use: the stored record is deleted.
     */
    public function verifyCode(string $number, string $purpose, string $code, string $context = ''): OtpResult
    {
        $phone = Phone::normalize($number);
        if ('' === $phone) {
            return OtpResult::fail('invalid_phone');
        }
        if ('' === $this->secret) {
            return OtpResult::fail('no_secret');
        }

        $code = preg_replace('/\D+/', '', $code);
        if (!is_string($code) || 6 !== strlen($code)) {
            return OtpResult::fail('invalid_format');
        }

        $recordKey = $this->key($phone, $purpose, $context, 'otp');
        $record = $this->storage->get($recordKey);
        if (!is_array($record) || !isset($record['hash'], $record['expires'])) {
            return OtpResult::fail('not_found');
        }

        $now = $this->now();
        if ((int) $record['expires'] <= $now) {
            $this->storage->delete($recordKey);

            return OtpResult::fail('expired');
        }

        $attempts = isset($record['attempts']) ? (int) $record['attempts'] : 0;
        if ($attempts >= $this->maxAttempts) {
            $this->storage->delete($recordKey);

            return OtpResult::fail('max_attempts');
        }

        $expected = (string) $record['hash'];
        $actual = $this->hash($code);
        if (!hash_equals($expected, $actual)) {
            ++$attempts;
            $record['attempts'] = $attempts;
            $ttl = max(1, (int) $record['expires'] - $now);
            $this->storage->set($recordKey, $record, $ttl);
            if ($attempts >= $this->maxAttempts) {
                $this->storage->delete($recordKey);

                return OtpResult::fail('max_attempts');
            }

            return OtpResult::fail('wrong_code');
        }

        $this->storage->delete($recordKey);

        return OtpResult::ok();
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, $this->secret);
    }

    private function key(string $phone, string $purpose, string $context, string $kind): string
    {
        $purpose = preg_replace('/[^a-z0-9_\-]/i', '', $purpose);
        if (!is_string($purpose) || '' === $purpose) {
            $purpose = 'login';
        }

        return 'kolaysms_otp_' . $kind . '_' . hash('sha256', $phone . '|' . $purpose . '|' . $context);
    }

    private function now(): int
    {
        return (int) call_user_func($this->clock);
    }

    private static function clamp(int $value, int $min, int $max): int
    {
        if ($value < $min) {
            return $min;
        }
        if ($value > $max) {
            return $max;
        }

        return $value;
    }
}
