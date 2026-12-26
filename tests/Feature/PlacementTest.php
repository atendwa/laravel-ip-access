<?php

declare(strict_types=1);

use Atendwa\IpAccess\Filament\Resources\AccessEntryResource;
use Atendwa\IpAccess\Filament\Resources\TrustedDeviceResource;
use Atendwa\IpAccess\IpAccessPlugin;
use Atendwa\IpAccess\Tests\Fixtures\OfficeCluster;
use Atendwa\IpAccess\Tests\Fixtures\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('has a place without any setting', function (): void {
    expect(AccessEntryResource::getNavigationIcon())->toBe('heroicon-o-globe-europe-africa')
        ->and(AccessEntryResource::getActiveNavigationIcon())->toBe('heroicon-o-globe-europe-africa')
        ->and(TrustedDeviceResource::getNavigationIcon())->toBe('heroicon-o-device-phone-mobile')
        ->and(TrustedDeviceResource::getNavigationLabel())->toBe('Trusted devices')
        ->and(AccessEntryResource::getNavigationLabel())->toBe('IP access')
        ->and(AccessEntryResource::shouldRegisterNavigation())->toBeTrue()
        ->and(AccessEntryResource::getNavigationParentItem())->toBeNull()
        ->and(AccessEntryResource::getNavigationGroup())->toBeNull()
        ->and(AccessEntryResource::getNavigationSort())->toBeNull()
        ->and(AccessEntryResource::getSlug())->toBe('ip-access')
        ->and(AccessEntryResource::getCluster())->toBeNull();
});

it('takes its place from the config, and the second page follows the first', function (): void {
    config()->set('ip-access.device_resource', ['sort' => 6, 'label' => 'Browsers']);
    config()->set('ip-access.resource', [
        'cluster' => OfficeCluster::class,
        'parent_item' => 'Settings',
        'group' => 'Security',
        'navigation' => false,
        'label' => 'Access',
        'slug' => 'access',
        'sort' => 5,
    ]);

    foreach ([AccessEntryResource::class, TrustedDeviceResource::class] as $resource) {
        expect($resource::getNavigationParentItem())->toBe('Settings')
            ->and($resource::getCluster())->toBe(OfficeCluster::class)
            ->and($resource::getNavigationGroup())->toBe('Security')
            ->and($resource::shouldRegisterNavigation())->toBeFalse();
    }

    expect(AccessEntryResource::getNavigationLabel())->toBe('Access')
        ->and(TrustedDeviceResource::getNavigationLabel())->toBe('Browsers')
        ->and(TrustedDeviceResource::getSlug())->toBe('trusted-devices')
        ->and(AccessEntryResource::getNavigationSort())->toBe(5)
        ->and(AccessEntryResource::getSlug())->toBe('access')
        ->and(TrustedDeviceResource::getNavigationSort())->toBe(6);
});

it('takes its place from the plugin before the config', function (): void {
    config()->set('ip-access.resource.group', 'Config');
    Filament::setCurrentPanel('placed');

    expect(AccessEntryResource::getActiveNavigationIcon())->toBe('heroicon-s-lock-closed')
        ->and(AccessEntryResource::getNavigationIcon())->toBe('heroicon-o-lock-closed')
        ->and(AccessEntryResource::getCluster())->toBe(OfficeCluster::class)
        ->and(TrustedDeviceResource::getCluster())->toBe(OfficeCluster::class)
        ->and(AccessEntryResource::getNavigationGroup())->toBe('Security')
        ->and(AccessEntryResource::getNavigationLabel())->toBe('Access')
        ->and(TrustedDeviceResource::getNavigationLabel())->toBe('Browsers')
        ->and(AccessEntryResource::getNavigationSort())->toBe(5)
        ->and(TrustedDeviceResource::getNavigationSort())->toBe(9);
});

it('keeps two panels apart', function (): void {
    config()->set('ip-access.resource.group', 'Config');

    Filament::setCurrentPanel('admin');
    expect(AccessEntryResource::getCluster())->toBeNull()
        ->and(AccessEntryResource::getNavigationGroup())->toBe('Config')
        ->and(Filament::getClusteredComponents(OfficeCluster::class))->toBeEmpty();

    Filament::setCurrentPanel('placed');
    expect(Filament::getClusteredComponents(OfficeCluster::class))
        ->toContain(AccessEntryResource::class, TrustedDeviceResource::class);
});

it('serves each panel its own address, from any panel', function (): void {
    foreach (['admin', 'placed'] as $current) {
        Filament::setCurrentPanel($current);

        expect(AccessEntryResource::getUrl(panel: 'admin'))->toEndWith('/admin/ip-access')
            ->and(TrustedDeviceResource::getUrl(panel: 'placed'))->toEndWith('/placed/office/trusted-devices')
            ->and(AccessEntryResource::getUrl(panel: 'placed'))->toEndWith('/placed/office/access');
    }
});

it('opens the page where it was placed', function (): void {
    actingAs(User::query()->create(['name' => 'Ann']));
    Gate::define('ViewAny:AccessEntry', fn (): bool => true);

    get('/placed/office/access')->assertOk()->assertSee('Access');
    get('/admin/ip-access')->assertOk()->assertSee('IP access');
    get('/placed/ip-access')->assertNotFound();
});

it('can go below another item', function (): void {
    $plugin = IpAccessPlugin::make()->navigationParentItem('Settings');

    expect($plugin->placement(AccessEntryResource::class, 'parent_item'))->toBe('Settings');
});

it('can be left out of the navigation', function (): void {
    $plugin = IpAccessPlugin::make()
        ->registerNavigation(condition: false, for: TrustedDeviceResource::class);

    expect($plugin->placement(AccessEntryResource::class, 'navigation'))->toBeNull()
        ->and($plugin->placement(TrustedDeviceResource::class, 'navigation'))->toBeFalse();
});
