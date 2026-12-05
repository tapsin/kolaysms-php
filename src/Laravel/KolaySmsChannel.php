<?php

declare(strict_types=1);

namespace KolaySms\Laravel;

use Illuminate\Notifications\Notification;
use KolaySms\Client;
use KolaySms\Exception\KolaySmsException;
use KolaySms\MessageResult;

/**
 * Laravel notification channel. Notifications should implement toKolaySms().
 */
class KolaySmsChannel
{
    /** @var Client */
    private $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * @param mixed $notifiable
     *
     * @throws KolaySmsException
     */
    public function send($notifiable, Notification $notification): ?MessageResult
    {
        if (!method_exists($notification, 'toKolaySms')) {
            return null;
        }

        $fallbackTo = $this->route($notifiable, $notification);
        $payload = $notification->toKolaySms($notifiable);
        $message = KolaySmsMessage::from($payload, $fallbackTo);

        if ('' === $message->getTo() || '' === $message->getMessage()) {
            return null;
        }

        return $this->client->send($message->getTo(), $message->getMessage())->throwOnFailure();
    }

    /**
     * @param mixed $notifiable
     */
    private function route($notifiable, Notification $notification): string
    {
        if (!is_object($notifiable) || !method_exists($notifiable, 'routeNotificationFor')) {
            return '';
        }

        $route = $notifiable->routeNotificationFor('kolaysms', $notification);
        if (is_string($route) && '' !== $route) {
            return $route;
        }

        $route = $notifiable->routeNotificationFor('KolaySms', $notification);
        if (is_string($route) && '' !== $route) {
            return $route;
        }

        return '';
    }
}
