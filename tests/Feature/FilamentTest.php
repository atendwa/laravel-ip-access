<?php

declare(strict_types=1);

use Atendwa\IpAccess\Enums\EntryAction;
use Atendwa\IpAccess\Filament\Resources\AccessEntryResource;
use Atendwa\IpAccess\Filament\Resources\AccessEntryResource\Pages\ManageAccessEntries;
use Atendwa\IpAccess\Filament\Resources\TrustedDeviceResource\Pages\ManageTrustedDevices;
use Atendwa\IpAccess\Models\AccessEntry;
use Atendwa\IpAccess\Models\TrustedDevice;
use Atendwa\IpAccess\Tests\Fixtures\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use function Pest\Laravel\actingAs;

function allowManagingAccess(string ...$abilities): void
{
    foreach ($abilities as $ability) {
        Gate::define("{$ability}:AccessEntry", fn (): bool => true);
    }
}

beforeEach(fn () => actingAs(User::query()->create(['name' => 'Ann'])));

it('is closed to users without the permission', function (): void {
    expect(AccessEntryResource::canAccess())->toBeFalse();

    Livewire::test(ManageAccessEntries::class)->assertForbidden();
});

it('asks one permission for each ability', function (string $ability, string $permission): void {
    $user = User::query()->sole();
    $entry = AccessEntry::query()->create(['ip_addresses' => ['10.0.0.1']]);

    expect(Gate::forUser($user)->allows($ability, $entry))->toBeFalse();

    allowManagingAccess($permission);

    expect(Gate::forUser($user)->allows($ability, $entry))->toBeTrue();
})->with([
    'delete any' => ['deleteAny', 'DeleteAny'],
    'view any' => ['viewAny', 'ViewAny'],
    'create' => ['create', 'Create'],
    'update' => ['update', 'Update'],
    'delete' => ['delete', 'Delete'],
    'view' => ['view', 'View'],
]);

it('lists the entries', function (): void {
    allowManagingAccess('ViewAny');
    $entry = AccessEntry::query()->create([
        'ip_addresses' => ['10.0.0.0/8'],
        'action' => EntryAction::Block,
        'label' => 'Guests',
    ]);

    Livewire::test(ManageAccessEntries::class)
        ->assertCanSeeTableRecords([$entry])
        ->assertSee('You are connected from 127.0.0.1')
        ->assertSee('10.0.0.0/8')
        ->assertSee('Block');
});

it('creates an entry', function (): void {
    allowManagingAccess('ViewAny', 'Create');

    Livewire::test(ManageAccessEntries::class)
        ->callAction(CreateAction::class, ['ip_addresses' => ['10.0.0.0/8', 'private'], 'label' => 'Office'])
        ->assertHasNoFormErrors();

    $entry = AccessEntry::query()->sole();

    expect($entry->ip_addresses)->toBe(['10.0.0.0/8', 'private'])
        ->and($entry->action)->toBe(EntryAction::Allow)
        ->and($entry->label)->toBe('Office');
});

it('refuses an address it cannot understand', function (): void {
    allowManagingAccess('ViewAny', 'Create');

    Livewire::test(ManageAccessEntries::class)
        ->callAction(CreateAction::class, ['ip_addresses' => ['10.0.0.0/99']])
        ->assertHasFormErrors(['ip_addresses.0']);

    expect(AccessEntry::query()->count())->toBe(0);
});

it('edits and deletes an entry', function (): void {
    allowManagingAccess('ViewAny', 'Update', 'Delete');
    $entry = AccessEntry::query()->create(['ip_addresses' => ['10.0.0.1']]);
    $page = Livewire::test(ManageAccessEntries::class);

    $page->callAction(TestAction::make(EditAction::class)->table($entry), ['ip_addresses' => ['10.0.0.2']])
        ->assertHasNoFormErrors();

    expect($entry->refresh()->ip_addresses)->toBe(['10.0.0.2']);

    $page->callAction(TestAction::make(DeleteAction::class)->table($entry));

    expect(AccessEntry::query()->count())->toBe(0);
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
