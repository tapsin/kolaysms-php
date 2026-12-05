<?php

declare(strict_types=1);

namespace KolaySms\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use KolaySms\Client;

/**
 * @method static \KolaySms\MessageResult send(string $number, string $message)
 * @method static bool isAsciiMode()
 *
 * @see Client
 */
class KolaySms extends Facade
{
    /**
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return Client::class;
    }
}
