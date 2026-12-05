<?php

declare(strict_types=1);

namespace KolaySms\Http;

use KolaySms\Exception\TransportException;

/**
 * Built-in cURL transport. Used when no PSR-18 client is provided.
 */
final class CurlTransport implements TransportInterface
{
    public function post(string $url, array $fields, array $headers = [], int $timeout = 15): TransportResponse
    {
        if (!function_exists('curl_init')) {
            throw new TransportException('The PHP cURL extension is required, or provide a PSR-18 HTTP client.');
        }

        $headerLines = [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: */*',
        ];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        $handle = curl_init($url);
        if (false === $handle) {
            throw new TransportException('Unable to initialise cURL.');
        }

        curl_setopt($handle, CURLOPT_POST, true);
        curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($fields, '', '&', PHP_QUERY_RFC3986));
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($handle, CURLOPT_HEADER, false);
        curl_setopt($handle, CURLOPT_HTTPHEADER, $headerLines);
        curl_setopt($handle, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, min(10, $timeout));

        $body = curl_exec($handle);
        $errno = curl_errno($handle);
        $error = curl_error($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        if (false === $body) {
            throw new TransportException('HTTP request failed: ' . $error, $errno);
        }

        return new TransportResponse($status, (string) $body);
    }
}
