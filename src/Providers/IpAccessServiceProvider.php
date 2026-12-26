<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Providers;

use Atendwa\IpAccess\Console\Commands\AddEntryCommand;
use Atendwa\IpAccess\Console\Commands\CheckAddressCommand;
use Atendwa\IpAccess\Console\Commands\RemoveEntryCommand;
use Atendwa\IpAccess\Console\Commands\TrustDeviceCommand;
use Atendwa\IpAccess\Console\Commands\UntrustDeviceCommand;
use Atendwa\IpAccess\Http\Middleware\RestrictIpAccess;
use Atendwa\IpAccess\Support\DeviceCookie;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Override;

class IpAccessServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/ip-access.php', 'ip-access');
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('ip-access', RestrictIpAccess::class);

        when(class_exists(Livewire::class), fn () => Livewire::addPersistentMiddleware([RestrictIpAccess::class]));

        when(config('ip-access.database'), fn () => $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations'));

        when(DeviceCookie::isEnabled(), $this->registerDevices(...));

        when($this->app->runningInConsole(), $this->registerForConsole(...));
    }

    private function registerDevices(): void
    {
        EncryptCookies::except(DeviceCookie::NAME);

        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'ip-access');
        $this->loadRoutesFrom(__DIR__ . '/../../routes/ip-access.php');
    }

    private function registerForConsole(): void
    {
        $this->publishesMigrations([
            __DIR__ . '/../../database/migrations' => $this->app->databasePath('migrations'),
        ], 'ip-access-migrations');

        $this->publishes([
            __DIR__ . '/../../config/ip-access.php' => $this->app->configPath('ip-access.php'),
        ], 'ip-access-config');

        $this->commands([
            CheckAddressCommand::class,
            RemoveEntryCommand::class,
            UntrustDeviceCommand::class,
            TrustDeviceCommand::class,
            AddEntryCommand::class,
        ]);
    }
}
