<?php

declare(strict_types=1);

use Atendwa\Whitelist\Enums\EntryAction;
use Atendwa\Whitelist\Filament\Resources\IpAddressWhitelistResource;
use Atendwa\Whitelist\Filament\Resources\IpAddressWhitelistResource\Pages\ManageIpAddressWhitelists;
use Atendwa\Whitelist\Filament\Resources\TrustedDeviceResource\Pages\ManageTrustedDevices;
use Atendwa\Whitelist\Models\IpAddressWhitelist;
use Atendwa\Whitelist\Models\TrustedDevice;
use Atendwa\Whitelist\Tests\Fixtures\OfficeCluster;
use Atendwa\Whitelist\Tests\Fixtures\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use function Pest\Laravel\actingAs;

function allowManagingWhitelist(string ...$abilities): void
{
    foreach ($abilities as $ability) {
        Gate::define("{$ability}:IpAddressWhitelist", fn (): bool => true);
    }
}

beforeEach(fn () => actingAs(User::query()->create(['name' => 'Ann'])));

it('is closed to users without the permission', function (): void {
    expect(IpAddressWhitelistResource::canAccess())->toBeFalse();

    Livewire::test(ManageIpAddressWhitelists::class)->assertForbidden();
});

it('asks one permission for each ability', function (string $ability, string $permission): void {
    $user = User::query()->sole();
    $entry = IpAddressWhitelist::query()->create(['ip_addresses' => ['10.0.0.1']]);

    expect(Gate::forUser($user)->allows($ability, $entry))->toBeFalse();

    allowManagingWhitelist($permission);

    expect(Gate::forUser($user)->allows($ability, $entry))->toBeTrue();
})->with([
    ['deleteAny', 'DeleteAny'],
    ['viewAny', 'ViewAny'],
    ['create', 'Create'],
    ['update', 'Update'],
    ['delete', 'Delete'],
    ['view', 'View'],
]);

it('lists the entries', function (): void {
    allowManagingWhitelist('ViewAny');
    $entry = IpAddressWhitelist::query()->create([
        'ip_addresses' => ['10.0.0.0/8'],
        'action' => EntryAction::Block,
        'label' => 'Guests',
    ]);

    Livewire::test(ManageIpAddressWhitelists::class)
        ->assertCanSeeTableRecords([$entry])
        ->assertSee('You are connected from 127.0.0.1')
        ->assertSee('10.0.0.0/8')
        ->assertSee('Block');
});

it('creates an entry', function (): void {
    allowManagingWhitelist('ViewAny', 'Create');

    Livewire::test(ManageIpAddressWhitelists::class)
        ->callAction(CreateAction::class, ['ip_addresses' => ['10.0.0.0/8', 'private'], 'label' => 'Office'])
        ->assertHasNoFormErrors();

    $entry = IpAddressWhitelist::query()->sole();

    expect($entry->ip_addresses)->toBe(['10.0.0.0/8', 'private'])
        ->and($entry->action)->toBe(EntryAction::Allow)
        ->and($entry->label)->toBe('Office');
});

it('refuses an address it cannot understand', function (): void {
    allowManagingWhitelist('ViewAny', 'Create');

    Livewire::test(ManageIpAddressWhitelists::class)
        ->callAction(CreateAction::class, ['ip_addresses' => ['10.0.0.0/99']])
        ->assertHasFormErrors(['ip_addresses.0']);

    expect(IpAddressWhitelist::query()->count())->toBe(0);
});

it('edits and deletes an entry', function (): void {
    allowManagingWhitelist('ViewAny', 'Update', 'Delete');
    $entry = IpAddressWhitelist::query()->create(['ip_addresses' => ['10.0.0.1']]);
    $page = Livewire::test(ManageIpAddressWhitelists::class);

    $page->callAction(TestAction::make(EditAction::class)->table($entry), ['ip_addresses' => ['10.0.0.2']])
        ->assertHasNoFormErrors();

    expect($entry->refresh()->ip_addresses)->toBe(['10.0.0.2']);

    $page->callAction(TestAction::make(DeleteAction::class)->table($entry));

    expect(IpAddressWhitelist::query()->count())->toBe(0);
});

it('takes its place in the navigation from the config', function (): void {
    expect(IpAddressWhitelistResource::getNavigationIcon())->toBe('heroicon-o-globe-europe-africa')
        ->and(IpAddressWhitelistResource::getNavigationGroup())->toBeNull()
        ->and(IpAddressWhitelistResource::getCluster())->toBeNull();

    config()->set('whitelist.resource', ['group' => 'Security', 'sort' => 5, 'cluster' => OfficeCluster::class]);

    expect(IpAddressWhitelistResource::getCluster())->toBe(OfficeCluster::class)
        ->and(IpAddressWhitelistResource::getNavigationGroup())->toBe('Security')
        ->and(IpAddressWhitelistResource::getNavigationSort())->toBe(5);
});

it('gives a link for a new device and stops trusting it', function (): void {
    Livewire::test(ManageTrustedDevices::class)->assertForbidden();

    Gate::define('ViewAny:TrustedDevice', fn (): bool => true);
    Livewire::test(ManageTrustedDevices::class)->assertActionHidden('trust');

    Gate::define('Create:TrustedDevice', fn (): bool => true);
    Gate::define('Delete:TrustedDevice', fn (): bool => true);

    $page = Livewire::test(ManageTrustedDevices::class)
        ->callAction('trust', ['label' => 'Ann, laptop'])
        ->assertHasNoFormErrors()
        ->assertNotified();

    $device = TrustedDevice::query()->sole();

    $page->assertCanSeeTableRecords([$device])
        ->assertSee('Waiting')
        ->callAction(TestAction::make(DeleteAction::class)->table($device));

    expect(TrustedDevice::query()->count())->toBe(0);
});
