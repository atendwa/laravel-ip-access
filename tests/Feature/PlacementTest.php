<?php

declare(strict_types=1);

use Atendwa\Whitelist\Filament\Resources\IpAddressWhitelistResource;
use Atendwa\Whitelist\Filament\Resources\TrustedDeviceResource;
use Atendwa\Whitelist\Tests\Fixtures\OfficeCluster;
use Atendwa\Whitelist\Tests\Fixtures\User;
use Atendwa\Whitelist\WhitelistPlugin;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('has a place without any setting', function (): void {
    expect(IpAddressWhitelistResource::getNavigationIcon())->toBe('heroicon-o-globe-europe-africa')
        ->and(IpAddressWhitelistResource::getActiveNavigationIcon())->toBe('heroicon-o-globe-europe-africa')
        ->and(TrustedDeviceResource::getNavigationIcon())->toBe('heroicon-o-device-phone-mobile')
        ->and(TrustedDeviceResource::getNavigationLabel())->toBe('Trusted devices')
        ->and(IpAddressWhitelistResource::getNavigationLabel())->toBe('Whitelist')
        ->and(IpAddressWhitelistResource::shouldRegisterNavigation())->toBeTrue()
        ->and(IpAddressWhitelistResource::getNavigationParentItem())->toBeNull()
        ->and(IpAddressWhitelistResource::getNavigationGroup())->toBeNull()
        ->and(IpAddressWhitelistResource::getNavigationSort())->toBeNull()
        ->and(IpAddressWhitelistResource::getSlug())->toBe('whitelist')
        ->and(IpAddressWhitelistResource::getCluster())->toBeNull();
});

it('takes its place from the config, and the second page follows the first', function (): void {
    config()->set('whitelist.device_resource', ['sort' => 6, 'label' => 'Browsers']);
    config()->set('whitelist.resource', [
        'cluster' => OfficeCluster::class,
        'parent_item' => 'Settings',
        'group' => 'Security',
        'navigation' => false,
        'label' => 'Access',
        'slug' => 'access',
        'sort' => 5,
    ]);

    foreach ([IpAddressWhitelistResource::class, TrustedDeviceResource::class] as $resource) {
        expect($resource::getNavigationParentItem())->toBe('Settings')
            ->and($resource::getCluster())->toBe(OfficeCluster::class)
            ->and($resource::getNavigationGroup())->toBe('Security')
            ->and($resource::shouldRegisterNavigation())->toBeFalse();
    }

    expect(IpAddressWhitelistResource::getNavigationLabel())->toBe('Access')
        ->and(TrustedDeviceResource::getNavigationLabel())->toBe('Browsers')
        ->and(TrustedDeviceResource::getSlug())->toBe('trusted-devices')
        ->and(IpAddressWhitelistResource::getNavigationSort())->toBe(5)
        ->and(IpAddressWhitelistResource::getSlug())->toBe('access')
        ->and(TrustedDeviceResource::getNavigationSort())->toBe(6);
});

it('takes its place from the plugin before the config', function (): void {
    config()->set('whitelist.resource.group', 'Config');
    Filament::setCurrentPanel('placed');

    expect(IpAddressWhitelistResource::getActiveNavigationIcon())->toBe('heroicon-s-lock-closed')
        ->and(IpAddressWhitelistResource::getNavigationIcon())->toBe('heroicon-o-lock-closed')
        ->and(IpAddressWhitelistResource::getCluster())->toBe(OfficeCluster::class)
        ->and(TrustedDeviceResource::getCluster())->toBe(OfficeCluster::class)
        ->and(IpAddressWhitelistResource::getNavigationGroup())->toBe('Security')
        ->and(IpAddressWhitelistResource::getNavigationLabel())->toBe('Access')
        ->and(TrustedDeviceResource::getNavigationLabel())->toBe('Browsers')
        ->and(IpAddressWhitelistResource::getNavigationSort())->toBe(5)
        ->and(TrustedDeviceResource::getNavigationSort())->toBe(9);
});

it('keeps two panels apart', function (): void {
    config()->set('whitelist.resource.group', 'Config');

    Filament::setCurrentPanel('admin');
    expect(IpAddressWhitelistResource::getCluster())->toBeNull()
        ->and(IpAddressWhitelistResource::getNavigationGroup())->toBe('Config')
        ->and(Filament::getClusteredComponents(OfficeCluster::class))->toBeEmpty();

    Filament::setCurrentPanel('placed');
    expect(Filament::getClusteredComponents(OfficeCluster::class))
        ->toContain(IpAddressWhitelistResource::class, TrustedDeviceResource::class);
});

it('serves each panel its own address, from any panel', function (): void {
    foreach (['admin', 'placed'] as $current) {
        Filament::setCurrentPanel($current);

        expect(IpAddressWhitelistResource::getUrl(panel: 'admin'))->toEndWith('/admin/whitelist')
            ->and(TrustedDeviceResource::getUrl(panel: 'placed'))->toEndWith('/placed/office/trusted-devices')
            ->and(IpAddressWhitelistResource::getUrl(panel: 'placed'))->toEndWith('/placed/office/access');
    }
});

it('opens the page where it was placed', function (): void {
    actingAs(User::query()->create(['name' => 'Ann']));
    Gate::define('ViewAny:IpAddressWhitelist', fn (): bool => true);

    get('/placed/office/access')->assertOk()->assertSee('Access');
    get('/admin/whitelist')->assertOk()->assertSee('Whitelist');
    get('/placed/whitelist')->assertNotFound();
});

it('can go below another item', function (): void {
    $plugin = WhitelistPlugin::make()->navigationParentItem('Settings');

    expect($plugin->placement(IpAddressWhitelistResource::class, 'parent_item'))->toBe('Settings');
});

it('can be left out of the navigation', function (): void {
    $plugin = WhitelistPlugin::make()
        ->registerNavigation(condition: false, for: TrustedDeviceResource::class);

    expect($plugin->placement(IpAddressWhitelistResource::class, 'navigation'))->toBeNull()
        ->and($plugin->placement(TrustedDeviceResource::class, 'navigation'))->toBeFalse();
});
