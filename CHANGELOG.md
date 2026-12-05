# Changelog

All notable changes to this project are documented in this file.

## 1.0.0 - 2026-12-05

- Initial release of `kolaysms/kolaysms-php`.
- `Client::send()` posts `token`, `numara` and `mesaj` to `https://kolaysms.com.tr/api/send`.
- Success is a 2xx response whose body contains `ID:<message id>` (case-insensitive prefix). The trimmed id is returned on `MessageResult`. Any other body is a failure; the truncated raw body is kept as the error text.
- Phone numbers are normalised to `905XXXXXXXXX`. Landlines and foreign numbers are rejected.
- ASCII transliteration of Turkish characters is **on by default**. KolaySMS accepts UTF-8, but delivery can depend on the mobile operator. Set `ascii_mode` to `false` to send UTF-8 unchanged.
- Typed exceptions: `MissingTokenException`, `InvalidPhoneException`, `EmptyMessageException`, `TransportException`, `ApiException`, `OtpException`.
- OTP helper with pluggable storage (`MemoryStorage`, `Psr16Storage`). Codes are stored as HMAC-SHA256 hashes and compared with `hash_equals`.
- Optional PSR-18 HTTP transport, with a built-in cURL fallback.
- Laravel 8–12 auto-discovered service provider, `KolaySms` facade, publishable `config/kolaysms.php` (`KOLAYSMS_TOKEN`), and a `kolaysms` notification channel (`toKolaySms()`).
- Licensed under MIT (the default for this package; it can be changed by the author).
