<?php

/**
 * KolaySMS client configuration (published as config/kolaysms.php).
 *
 * ASCII mode is on by default because some mobile operators may not deliver
 * UTF-8. KolaySMS itself accepts UTF-8; set KOLAYSMS_ASCII_MODE=false if you
 * have confirmed delivery of accented text.
 */

return [
    'token' => env('KOLAYSMS_TOKEN', ''),
    'ascii_mode' => filter_var(env('KOLAYSMS_ASCII_MODE', true), FILTER_VALIDATE_BOOLEAN),
    'endpoint' => env('KOLAYSMS_ENDPOINT', 'https://kolaysms.com.tr/api/send'),
    'timeout' => (int) env('KOLAYSMS_TIMEOUT', 15),
    'otp' => [
        'secret' => env('KOLAYSMS_OTP_SECRET', ''),
        'expiry' => (int) env('KOLAYSMS_OTP_EXPIRY', 300),
        'cooldown' => (int) env('KOLAYSMS_OTP_COOLDOWN', 60),
        'max_sends' => (int) env('KOLAYSMS_OTP_MAX_SENDS', 5),
        'max_attempts' => (int) env('KOLAYSMS_OTP_MAX_ATTEMPTS', 5),
        'template' => env(
            'KOLAYSMS_OTP_TEMPLATE',
            'Your verification code is {code}. It is valid for {minutes} minutes.'
        ),
    ],
];
