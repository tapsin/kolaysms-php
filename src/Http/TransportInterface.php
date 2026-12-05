<?php

declare(strict_types=1);

namespace KolaySms\Http;

use KolaySms\Exception\TransportException;

/**
 * HTTP transport used by the client. Implementations must not log the token.
 */
interface TransportInterface
{
    /**
     * POST form fields to the given URL.
     *
     * @param array<string, string> $fields  Form fields (may include the API token).
     * @param array<string, string> $headers Extra headers (name => value).
     *
     * @throws TransportException When the request cannot be completed.
     */
    public function post(string $url, array $fields, array $headers = [], int $timeout = 15): TransportResponse;
}
