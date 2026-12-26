<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Tests;

use Atendwa\Whitelist\Providers\WhitelistServiceProvider;
use Atendwa\Whitelist\Support\MacAddressResolver;
use Atendwa\Whitelist\Tests\Fixtures\PlacedPanel;
use Atendwa\Whitelist\Tests\Fixtures\TestPanel;
use Atendwa\Whitelist\Tests\Fixtures\User;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\PendingCommand;
use Livewire\LivewireServiceProvider;
use LogicException;
use Orchestra\Testbench\TestCase as Orchestra;
use Override;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        app()->instance(MacAddressResolver::class, new MacAddressResolver(__DIR__ . '/Fixtures/arp'));
    }

    /**
     * @param  array<array-key, mixed>  $parameters
     *
     * @throws LogicException
     */
    public function artisan($command, $parameters = []): PendingCommand
    {
        $pending = parent::artisan($command, $parameters);

        return $pending instanceof PendingCommand ? $pending : throw new LogicException('Expected a pending command.');
    }

    #[Override]
    protected function getPackageProviders($app): array
    {
        return [
            BladeCaptureDirectiveServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            NotificationsServiceProvider::class,
            BladeIconsServiceProvider::class,
            InfolistsServiceProvider::class,
            WhitelistServiceProvider::class,
            LivewireServiceProvider::class,
            FilamentServiceProvider::class,
            SupportServiceProvider::class,
            SchemasServiceProvider::class,
            ActionsServiceProvider::class,
            WidgetsServiceProvider::class,
            TablesServiceProvider::class,
            FormsServiceProvider::class,
            PlacedPanel::class,
            TestPanel::class,
        ];
    }

    #[Override]
    protected function defineEnvironment($app): void
    {
        config()->set('app.key', 'base64:' . base64_encode(str_repeat('k', 32)));
        config()->set('auth.providers.users.model', User::class);
        config()->set('database.default', 'testing');
        config()->set('whitelist.devices.enabled', true);
    }

    #[Override]
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/database');
    }
}
