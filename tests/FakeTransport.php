<?php

declare(strict_types=1);

namespace KolaySms\Tests;

use KolaySms\Exception\TransportException;
use KolaySms\Http\TransportInterface;
use KolaySms\Http\TransportResponse;

/**
 * Records POSTs and returns a scripted response. Never talks to the network.
 */
final class FakeTransport implements TransportInterface
{
    /** @var array<int, array{url:string, fields:array<string,string>, headers:array<string,string>, timeout:int}> */
    public $calls = [];

    /** @var callable|TransportResponse|null */
    private $responder;

    /**
     * @param callable|TransportResponse|null $responder
     */
    public function __construct($responder = null)
    {
        $this->responder = $responder;
    }

    /**
     * @param callable|TransportResponse $responder
     */
    public function respondWith($responder): void
    {
        $this->responder = $responder;
    }

    public function post(string $url, array $fields, array $headers = [], int $timeout = 15): TransportResponse
    {
        $this->calls[] = [
            'url' => $url,
            'fields' => $fields,
            'headers' => $headers,
            'timeout' => $timeout,
        ];

        if (null === $this->responder) {
            return new TransportResponse(200, 'ID:fake-1');
        }

        if ($this->responder instanceof TransportResponse) {
            return $this->responder;
        }

        $result = call_user_func($this->responder, $url, $fields, $headers, $timeout);
        if ($result instanceof TransportResponse) {
            return $result;
        }
        if ($result instanceof TransportException) {
            throw $result;
        }

        throw new TransportException('Fake transport returned an unexpected value.');
    }

    /**
     * @return array<string, string>|null
     */
    public function lastFields(): ?array
    {
        if ([] === $this->calls) {
            return null;
        }

        return $this->calls[count($this->calls) - 1]['fields'];
    }
}
