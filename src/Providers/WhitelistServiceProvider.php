<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Providers;

use Atendwa\Whitelist\Console\Commands\AddEntryCommand;
use Atendwa\Whitelist\Console\Commands\CheckAddressCommand;
use Atendwa\Whitelist\Console\Commands\RemoveEntryCommand;
use Atendwa\Whitelist\Http\Middleware\AllowWhitelistedIps;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Override;

class WhitelistServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/whitelist.php', 'whitelist');
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('whitelisted', AllowWhitelistedIps::class);

        when(class_exists(Livewire::class), fn () => Livewire::addPersistentMiddleware([AllowWhitelistedIps::class]));

        when(config('whitelist.database'), fn () => $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations'));

        when($this->app->runningInConsole(), $this->registerForConsole(...));
    }

    private function registerForConsole(): void
    {
        $this->publishesMigrations([
            __DIR__ . '/../../database/migrations' => $this->app->databasePath('migrations'),
        ], 'whitelist-migrations');

        $this->publishes([
            __DIR__ . '/../../config/whitelist.php' => $this->app->configPath('whitelist.php'),
        ], 'whitelist-config');

        $this->commands([
            CheckAddressCommand::class,
            RemoveEntryCommand::class,
            AddEntryCommand::class,
        ]);
    }
}
