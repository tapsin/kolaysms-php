<?php

declare(strict_types=1);

namespace KolaySms\Laravel;

use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;
use KolaySms\Client;
use KolaySms\Http\TransportInterface;
use KolaySms\Otp\MemoryStorage;
use KolaySms\Otp\OtpService;
use KolaySms\Otp\Psr16Storage;
use KolaySms\Otp\StorageInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Auto-discovered Laravel service provider (Laravel 8–12).
 */
class KolaySmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->configFile(), 'kolaysms');

        $this->app->singleton(Client::class, function ($app) {
            $config = $app['config']->get('kolaysms', []);
            if (!is_array($config)) {
                $config = [];
            }

            $transport = null;
            if ($app->bound(TransportInterface::class)) {
                $transport = $app->make(TransportInterface::class);
            }

            $token = isset($config['token']) ? (string) $config['token'] : '';

            return new Client($token, $config, $transport);
        });

        $this->app->alias(Client::class, 'kolaysms');

        $this->app->singleton(StorageInterface::class, function ($app) {
            if ($app->bound(CacheInterface::class)) {
                return new Psr16Storage($app->make(CacheInterface::class));
            }
            if ($app->bound('cache.store')) {
                $store = $app->make('cache.store');
                if ($store instanceof CacheInterface) {
                    return new Psr16Storage($store);
                }
            }

            return new MemoryStorage();
        });

        $this->app->singleton(OtpService::class, function ($app) {
            $otp = $app['config']->get('kolaysms.otp', []);
            if (!is_array($otp)) {
                $otp = [];
            }

            return new OtpService(
                $app->make(Client::class),
                $app->make(StorageInterface::class),
                $otp
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes(
                [
                    $this->configFile() => $this->app->configPath('kolaysms.php'),
                ],
                'kolaysms-config'
            );
        }

        if (class_exists(ChannelManager::class)) {
            Notification::extend('kolaysms', function ($app) {
                return new KolaySmsChannel($app->make(Client::class));
            });
        }
    }

    private function configFile(): string
    {
        return dirname(__DIR__, 2) . '/config/kolaysms.php';
    }
}
