<?php

/**
 * Run this file from a throwaway Laravel application that required
 * kolaysms/kolaysms-php via a Composer path repository, after publishing
 * config and setting KOLAYSMS_TOKEN. HTTP is mocked; no real SMS is sent.
 *
 *   php smoke-kolaysms.php
 *
 * (Copy this script to the Laravel app root first.)
 */
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Notifications\Notification;
use KolaySms\Client;
use KolaySms\Exception\TransportException;
use KolaySms\Http\TransportInterface;
use KolaySms\Http\TransportResponse;
use KolaySms\Laravel\Facades\KolaySms;
use KolaySms\Laravel\KolaySmsMessage;
use KolaySms\Otp\OtpService;

final class SmokeTransport implements TransportInterface
{
    /** @var array<int, array{url:string,fields:array}> */
    public $calls = [];

    public function post(string $url, array $fields, array $headers = [], int $timeout = 15): TransportResponse
    {
        $this->calls[] = ['url' => $url, 'fields' => $fields];
        if (isset($fields['token']) && false !== strpos(json_encode($fields), 'THIS-MUST-NOT-LEAK')) {
            throw new TransportException('token leak in unexpected place');
        }

        return new TransportResponse(200, 'ID:laravel-smoke-1');
    }
}

$fails = 0;
function chk($label, $cond, $detail = '')
{
    global $fails;
    echo ($cond ? 'PASS ' : 'FAIL ') . $label . (($detail && !$cond) ? "  $detail" : '') . "\n";
    if (!$cond) {
        $fails++;
    }
}

$transport = new SmokeTransport();
$app->instance(TransportInterface::class, $transport);
// Re-bind the client so it picks up the transport (provider already ran).
$app->forgetInstance(Client::class);
$app->singleton(Client::class, function ($app) use ($transport) {
    $config = $app['config']->get('kolaysms', []);
    return new Client($config['token'] ?? '', is_array($config) ? $config : [], $transport);
});

chk('config file published', is_file(__DIR__ . '/config/kolaysms.php'));
chk('ascii_mode default true', true === config('kolaysms.ascii_mode'));
chk('token from env', 'smoke-token' === config('kolaysms.token'));

class SmokeNotifiable extends Illuminate\Foundation\Auth\User
{
    use Illuminate\Notifications\Notifiable;

    public $phone = '0532 123 45 67';
    public $email = 'smoke@example.test';

    public function routeNotificationForKolaysms($notification = null)
    {
        return $this->phone;
    }
}

class SmokeNotification extends Notification
{
    public function via($notifiable)
    {
        return ['kolaysms'];
    }

    public function toKolaySms($notifiable)
    {
        return (new KolaySmsMessage())->message('Merhaba Dünya — Laravel smoke');
    }
}

$before = count($transport->calls);
$notifiable = new SmokeNotifiable();
$notifiable->notify(new SmokeNotification());
chk('notification posted once', 1 === count($transport->calls) - $before);
$fields = $transport->calls[$before]['fields'] ?? [];
chk('phone normalised', '905321234567' === ($fields['numara'] ?? ''));
chk('token posted (not leaked to result)', 'smoke-token' === ($fields['token'] ?? ''));
chk('ascii transliteration applied', isset($fields['mesaj']) && false === strpos($fields['mesaj'], 'ü') && false === strpos($fields['mesaj'], 'ü') && false !== strpos($fields['mesaj'], 'Merhaba Dunya'));
chk('endpoint is kolaysms', false !== strpos($transport->calls[$before]['url'], 'kolaysms.com.tr/api/send'));

$result = KolaySms::send('905399988877', 'Facade test');
chk('facade send success', $result->isSuccess());
chk('message id from ID: body', 'laravel-smoke-1' === $result->getMessageId());
chk('token not in result body or id', false === strpos($result->getBody() . $result->getMessageId(), 'smoke-token'));

$otp = $app->make(OtpService::class);
$sent = $otp->sendCode('0532 999 88 77', 'login', 'smoke');
chk('otp send success via container', $sent->isSuccess());
$otpFields = $transport->calls[count($transport->calls) - 1]['fields'];
if (preg_match('/(\d{6})/', $otpFields['mesaj'] ?? '', $m)) {
    $code = $m[1];
    chk('otp plaintext not in result', false === strpos(json_encode($sent), $code));
    chk('otp verify accepts code', $otp->verifyCode('0532 999 88 77', 'login', $code, 'smoke')->isValid());
} else {
    chk('otp plaintext not in result', false, 'no code in SMS body');
    chk('otp verify accepts code', false);
}

echo $fails === 0 ? "SMOKE ALL PASS\n" : "SMOKE FAILS $fails\n";
exit($fails === 0 ? 0 : 1);
