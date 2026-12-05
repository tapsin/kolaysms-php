<?php

declare(strict_types=1);

namespace KolaySms\Tests;

use KolaySms\Client;
use KolaySms\Exception\ApiException;
use KolaySms\Exception\EmptyMessageException;
use KolaySms\Exception\InvalidPhoneException;
use KolaySms\Exception\MissingTokenException;
use KolaySms\Exception\TransportException;
use KolaySms\Http\TransportResponse;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    public function testSendSuccessParsesMessageId(): void
    {
        $transport = new FakeTransport(new TransportResponse(200, 'ID:abcdef'));
        $client = new Client('token-value', [], $transport);
        $result = $client->send('0532 123 45 67', 'Hello');

        self::assertTrue($result->isSuccess());
        self::assertSame('abcdef', $result->getMessageId());
        self::assertSame(200, $result->getHttpCode());
        self::assertSame('', $result->getErrorCode());
        self::assertSame('905321234567', $transport->lastFields()['numara']);
        self::assertSame('token-value', $transport->lastFields()['token']);
        self::assertSame('Hello', $transport->lastFields()['mesaj']);
        $json = json_encode($result);
        self::assertIsString($json);
        self::assertStringNotContainsString('token-value', $json);
    }

    public function testSendSuccessAllowsWhitespaceAndLowercasePrefix(): void
    {
        $transport = new FakeTransport(new TransportResponse(200, "  id:  xyz789; \n"));
        $client = new Client('t', [], $transport);
        $result = $client->send('905321234567', 'Hi');

        self::assertTrue($result->isSuccess());
        self::assertSame('xyz789', $result->getMessageId());
    }

    public function testEmptyBodyIsFailure(): void
    {
        $transport = new FakeTransport(new TransportResponse(200, ''));
        $result = (new Client('t', [], $transport))->send('905321234567', 'Hi');

        self::assertFalse($result->isSuccess());
        self::assertSame('', $result->getMessageId());
        self::assertSame('api_error', $result->getErrorCode());
        self::assertSame('', $result->getBody());
    }

    public function testHttpErrorWinsEvenIfBodyContainsId(): void
    {
        $transport = new FakeTransport(new TransportResponse(500, 'ID:should-not-count'));
        $result = (new Client('t', [], $transport))->send('905321234567', 'Hi');

        self::assertFalse($result->isSuccess());
        self::assertSame('', $result->getMessageId());
        self::assertSame('http_error', $result->getErrorCode());
        self::assertSame('ID:should-not-count', $result->getBody());
        self::assertSame(500, $result->getHttpCode());
    }

    public function testFailureBodyIsTruncated(): void
    {
        $body = str_repeat('E', 1500);
        $transport = new FakeTransport(new TransportResponse(200, $body));
        $result = (new Client('t', [], $transport))->send('905321234567', 'Hi');

        self::assertFalse($result->isSuccess());
        self::assertSame(1000, strlen($result->getBody()));
    }

    public function testThrowOnFailureRaisesApiException(): void
    {
        $transport = new FakeTransport(new TransportResponse(200, 'ERR no credits'));
        $result = (new Client('t', [], $transport))->send('905321234567', 'Hi');

        try {
            $result->throwOnFailure();
            self::fail('Expected ApiException');
        } catch (ApiException $exception) {
            self::assertSame('ERR no credits', $exception->getBody());
            self::assertSame('api_error', $exception->getErrorCode());
            self::assertSame(200, $exception->getHttpCode());
        }
    }

    public function testMissingToken(): void
    {
        $this->expectException(MissingTokenException::class);
        (new Client('  ', [], new FakeTransport()))->send('905321234567', 'Hi');
    }

    public function testInvalidPhone(): void
    {
        $this->expectException(InvalidPhoneException::class);
        (new Client('t', [], new FakeTransport()))->send('0212 123 45 67', 'Hi');
    }

    public function testEmptyMessage(): void
    {
        $this->expectException(EmptyMessageException::class);
        (new Client('t', [], new FakeTransport()))->send('905321234567', '   ');
    }

    public function testTransportExceptionBubbles(): void
    {
        $transport = new FakeTransport(static function () {
            throw new TransportException('network down');
        });
        $this->expectException(TransportException::class);
        (new Client('t', [], $transport))->send('905321234567', 'Hi');
    }

    public function testAsciiModeIsOnByDefaultAndTransliterates(): void
    {
        $transport = new FakeTransport();
        $client = new Client('t', [], $transport);
        self::assertTrue($client->isAsciiMode());
        $client->send('905321234567', 'Çiğ köfte ŞĞÜIı');
        self::assertSame('Cig kofte SGUIi', $transport->lastFields()['mesaj']);
    }

    public function testAsciiModeOffLeavesUtf8(): void
    {
        $transport = new FakeTransport();
        $client = new Client('t', ['ascii_mode' => false], $transport);
        self::assertFalse($client->isAsciiMode());
        $message = 'Çiğ köfte';
        $client->send('905321234567', $message);
        self::assertSame($message, $transport->lastFields()['mesaj']);
    }

    /**
     * @dataProvider parseProvider
     */
    public function testParseMessageId(string $body, string $expected): void
    {
        self::assertSame($expected, Client::parseMessageId($body));
    }

    /**
     * @return array<string, array{0:string,1:string}>
     */
    public function parseProvider(): array
    {
        return [
            'plain' => ['ID:abcdef', 'abcdef'],
            'space' => ['ID:  abcdef', 'abcdef'],
            'lowercase' => ['id:xyz', 'xyz'],
            'trailing punctuation' => ['ID:abc,', 'abc'],
            'empty' => ['', ''],
            'ok only' => ['OK', ''],
            'no id' => ['error: failed', ''],
        ];
    }
}
