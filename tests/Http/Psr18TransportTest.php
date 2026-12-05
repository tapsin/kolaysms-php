<?php

declare(strict_types=1);

namespace KolaySms\Tests\Http;

use KolaySms\Client;
use KolaySms\Exception\TransportException;
use KolaySms\Http\Psr18Transport;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class Psr18TransportTest extends TestCase
{
    public function testPostsFormBodyAndParsesSuccess(): void
    {
        $factory = new Psr17Factory();
        $captured = [];
        $http = new class ($factory, $captured) implements ClientInterface {
            /** @var Psr17Factory */
            private $factory;

            /** @var array */
            public $captured;

            public function __construct(Psr17Factory $factory, array &$captured)
            {
                $this->factory = $factory;
                $this->captured = &$captured;
            }

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->captured['method'] = $request->getMethod();
                $this->captured['uri'] = (string) $request->getUri();
                $this->captured['body'] = (string) $request->getBody();
                $this->captured['contentType'] = $request->getHeaderLine('Content-Type');

                return $this->factory->createResponse(200)->withBody($this->factory->createStream('ID:psr-42'));
            }
        };

        $transport = new Psr18Transport($http, $factory, $factory);
        $result = (new Client('secret-token', ['ascii_mode' => true], $transport))
            ->send('0532 111 22 33', 'Merhaba');

        self::assertTrue($result->isSuccess());
        self::assertSame('psr-42', $result->getMessageId());
        self::assertSame('POST', $http->captured['method']);
        self::assertSame(Client::ENDPOINT, $http->captured['uri']);
        self::assertSame('application/x-www-form-urlencoded', $http->captured['contentType']);
        parse_str($http->captured['body'], $fields);
        self::assertSame('secret-token', $fields['token']);
        self::assertSame('905321112233', $fields['numara']);
        self::assertSame('Merhaba', $fields['mesaj']);
    }

    public function testClientExceptionBecomesTransportException(): void
    {
        $factory = new Psr17Factory();
        $http = new class () implements ClientInterface {
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                throw new class ('boom') extends \RuntimeException implements ClientExceptionInterface {
                };
            }
        };

        $transport = new Psr18Transport($http, $factory, $factory);
        $this->expectException(TransportException::class);
        (new Client('t', [], $transport))->send('905321234567', 'Hi');
    }
}
