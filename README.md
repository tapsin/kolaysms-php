# kolaysms/kolaysms-php

PHP client for the [KolaySMS](https://kolaysms.com.tr) SMS API. It has no hard framework dependency, targets PHP 7.4+, and optionally integrates with Laravel 8–12.

A **KolaySMS account and API token are required**. This library is not affiliated with WordPress.org, Automattic, or Laravel LLC.

The default license is **MIT**. The author can change that later if needed.

> **Turkish:** See [README.tr.md](README.tr.md) for the Turkish documentation.

## Installation

```bash
composer require kolaysms/kolaysms-php
```

Until the package is published on Packagist, require it from a path or VCS repository.

## Sending an SMS

```php
use KolaySms\Client;
use KolaySms\Exception\KolaySmsException;

$client = new Client(getenv('KOLAYSMS_TOKEN'));

try {
    $result = $client->send('0532 123 45 67', 'Merhaba Dünya');
    if ($result->isSuccess()) {
        echo $result->getMessageId();
    } else {
        // Failure body (truncated), no token is included
        echo $result->getErrorCode() . ': ' . $result->getBody();
    }

    // Or throw a typed ApiException on failure:
    $result->throwOnFailure();
} catch (KolaySmsException $e) {
    // Invalid phone, empty message, missing token, transport error, or API failure
}
```

`send()` posts `token`, `numara` and `mesaj` to `https://kolaysms.com.tr/api/send`.

- Phone numbers such as `0532…`, `+90 532…`, `0090…` and `532…` are normalised to `905XXXXXXXXX`. Landlines and foreign numbers are rejected (`InvalidPhoneException`).
- A successful HTTP 2xx body contains `ID:` followed by a message id. That id is trimmed and returned. Any other body (or a non-2xx HTTP status, even if the body happens to contain `ID:`) is a failure, and the truncated raw body is available as the error text.
- The API token is never returned in results or exception messages.

### ASCII mode (on by default)

Turkish characters are transliterated to ASCII before send (`Çiğ` → `Cig`). **Leave this on** unless you have confirmed that accented text is delivered. KolaySMS itself accepts UTF-8, but some mobile operators may not deliver messages that contain Turkish characters.

```php
$client = new Client($token, ['ascii_mode' => false]); // send UTF-8 unchanged
```

### HTTP transport

By default the client uses a built-in cURL transport (`ext-curl`). You can inject any `KolaySms\Http\TransportInterface`, including `KolaySms\Http\Psr18Transport` with a PSR-18 client and PSR-17 request/stream factories.

```php
use KolaySms\Client;
use KolaySms\Http\Psr18Transport;

$transport = new Psr18Transport($psr18Client, $requestFactory, $streamFactory);
$client = new Client($token, [], $transport);
```

## OTP helper

```php
use KolaySms\Client;
use KolaySms\Otp\MemoryStorage;   // or Psr16Storage($psr16Cache)
use KolaySms\Otp\OtpService;

$otp = new OtpService($client, new MemoryStorage(), [
    'secret' => getenv('KOLAYSMS_OTP_SECRET'), // required; used as the HMAC key
    'expiry' => 300,
    'cooldown' => 60,
    'max_sends' => 5,
    'max_attempts' => 5,
]);

$otp->sendCode('0532 123 45 67', 'login', $sessionId);
// The plaintext code is sent in the SMS only. It is stored as HMAC-SHA256 and never returned.

$check = $otp->verifyCode('0532 123 45 67', 'login', $userInput, $sessionId);
if ($check->isValid()) {
    // single-use: the hash is deleted
}
```

Comparison uses `hash_equals`. `sendCode()` / `verifyCode()` never include the plaintext code in the result object.

## Laravel

The service provider and `KolaySms` facade are auto-discovered.

```bash
php artisan vendor:publish --tag=kolaysms-config
```

Set `KOLAYSMS_TOKEN` in `.env`. Optional: `KOLAYSMS_ASCII_MODE`, `KOLAYSMS_OTP_SECRET`, and the other keys in `config/kolaysms.php`.

```php
use KolaySms\Laravel\Facades\KolaySms;

KolaySms::send('0532 123 45 67', 'Merhaba');
```

### Notification channel

Return a string, an array, or a `KolaySmsMessage` from `toKolaySms()`:

```php
use Illuminate\Notifications\Notification;
use KolaySms\Laravel\KolaySmsMessage;

class LoginCode extends Notification
{
    public function via($notifiable)
    {
        return ['kolaysms'];
    }

    public function toKolaySms($notifiable)
    {
        return (new KolaySmsMessage())
            ->message('Your code is ' . $this->code);
        // Or: return ['to' => $notifiable->phone, 'message' => '...'];
    }
}

// On the notifiable:
public function routeNotificationForKolaysms($notification)
{
    return $this->phone;
}
```

The channel uses the bound `KolaySms\Client`. Bind `KolaySms\Http\TransportInterface` in a service provider if you want to swap the HTTP layer (for example in tests).

If a PSR-16 `CacheInterface` (or Laravel’s `cache.store`) is available, the OTP service uses it; otherwise it falls back to in-memory storage (not suitable for multiple app servers).

Laravel 8–12 APIs used here (`ServiceProvider`, config publish, `Notification::extend`, facades) are intended to be compatible across those versions. Runtime smoke tests on this box (PHP 8.4.28, Europe/Istanbul) passed on Laravel 11.57.2, 12.75.0 and 13.45.0 (a current `composer create-project laravel/laravel` currently installs Laravel 13). Laravel 8–10 were not executed here because this PHP runtime is newer than those versions officially support.

## Requirements

- PHP 7.4 or later
- `ext-curl` for the built-in transport, **or** a PSR-18 client

## Development

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/phpcs
```

Do not send real SMS from tests. Unit tests mock the HTTP transport.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).
