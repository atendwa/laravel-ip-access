<?php

declare(strict_types=1);

use Atendwa\IpAccess\Enums\EntryAction;
use Atendwa\IpAccess\Models\AccessEntry;
use function Pest\Laravel\freezeTime;

it('adds an entry', function (): void {
    freezeTime();

    $this->artisan('ip-access:add', [
        'addresses' => ['10.0.0.0/8', 'AA-BB-CC-00-11-22'],
        '--label' => 'Contractor',
        '--until' => '+2 days',
        '--user' => '7',
    ])->assertSuccessful();

    $entry = AccessEntry::query()->sole();

    expect($entry->ip_addresses)->toBe(['10.0.0.0/8', 'aa:bb:cc:00:11:22'])
        ->and($entry->expires_at?->timestamp)->toBe(now()->addDays(2)->timestamp)
        ->and($entry->action)->toBe(EntryAction::Allow)
        ->and($entry->label)->toBe('Contractor')
        ->and($entry->user_id)->toBe(7);
});

it('blocks an address', function (): void {
    $this->artisan('ip-access:add', ['addresses' => ['10.0.0.66'], '--block' => true])->assertSuccessful();

    expect(AccessEntry::query()->sole()->action)->toBe(EntryAction::Block);
});

it('saves nothing when a value is wrong', function (array $arguments): void {
    $this->artisan('ip-access:add', $arguments)->assertFailed();

    expect(AccessEntry::query()->count())->toBe(0);
})->with([
    'address' => [['addresses' => ['10.0.0.1', 'nonsense']]],
    'date' => [['addresses' => ['10.0.0.1'], '--until' => 'someday-ish']],
]);

it('says which entry decides', function (string $ip, string $reason, int $code): void {
    config()->set('ip-access.block', ['10.0.0.66']);
    config()->set('ip-access.allow', ['10.0.0.0/8']);

    $this->artisan('ip-access:check', ['ip' => $ip])->expectsOutputToContain($reason)->assertExitCode($code);
})->with([
    'allowed' => ['10.0.0.1', 'Allowed by 10.0.0.0/8.', 0],
    'blocked' => ['10.0.0.66', 'Blocked by 10.0.0.66.', 1],
    'unknown' => ['8.8.8.8', 'Denied: no entry allows it.', 1],
    'not an address' => ['nonsense', 'is not an IP address', 2],
]);

it('says that the check is off', function (): void {
    config()->set('ip-access.enabled', false);

    $this->artisan('ip-access:check', ['ip' => '8.8.8.8'])->expectsOutputToContain('The check is off')->assertFailed();
});

it('removes an entry by its ID', function (): void {
    $entry = AccessEntry::query()->create(['ip_addresses' => ['10.0.0.1']]);

    $this->artisan('ip-access:remove', ['id' => (string) $entry->id])->assertSuccessful();

    expect(AccessEntry::query()->count())->toBe(0);
});

it('lets you choose the entry to remove', function (): void {
    $entry = AccessEntry::query()->create(['ip_addresses' => ['10.0.0.1'], 'label' => 'Office']);
    AccessEntry::query()->create(['ip_addresses' => ['10.0.0.2']]);

    $this->artisan('ip-access:remove')
        ->expectsQuestion('Which one should be removed?', (string) $entry->id)
        ->assertSuccessful();

    expect(AccessEntry::query()->sole()->ip_addresses)->toBe(['10.0.0.2']);
});

it('says when there is nothing to remove', function (): void {
    $this->artisan('ip-access:remove', ['id' => '9'])->expectsOutputToContain('There is nothing to remove.')->assertSuccessful();

    AccessEntry::query()->create(['ip_addresses' => ['10.0.0.1']]);

    $this->artisan('ip-access:remove', ['id' => '999'])->expectsOutputToContain('There is nothing with that ID.')->assertFailed();
});
