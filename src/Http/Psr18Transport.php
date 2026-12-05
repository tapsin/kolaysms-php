<?php

declare(strict_types=1);

namespace KolaySms\Http;

use KolaySms\Exception\TransportException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Optional PSR-18 transport. Requires psr/http-client and a request/stream factory.
 */
final class Psr18Transport implements TransportInterface
{
    /** @var ClientInterface */
    private $client;

    /** @var RequestFactoryInterface */
    private $requestFactory;

    /** @var StreamFactoryInterface */
    private $streamFactory;

    public function __construct(
        ClientInterface $client,
        RequestFactoryInterface $requestFactory,
        StreamFactoryInterface $streamFactory
    ) {
        $this->client = $client;
        $this->requestFactory = $requestFactory;
        $this->streamFactory = $streamFactory;
    }

    public function post(string $url, array $fields, array $headers = [], int $timeout = 15): TransportResponse
    {
        unset($timeout); // PSR-18 clients configure timeouts themselves.

        $encoded = http_build_query($fields, '', '&', PHP_QUERY_RFC3986);
        $request = $this->requestFactory->createRequest('POST', $url)
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withHeader('Accept', '*/*')
            ->withBody($this->streamFactory->createStream($encoded));

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        try {
            $response = $this->client->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw new TransportException('HTTP request failed: ' . $exception->getMessage(), 0, $exception);
        }

        return new TransportResponse($response->getStatusCode(), (string) $response->getBody());
    }
}
