<?php

declare(strict_types=1);

use Atendwa\Whitelist\Enums\EntryAction;
use Atendwa\Whitelist\Models\IpAddressWhitelist;
use function Pest\Laravel\freezeTime;

it('adds an entry', function (): void {
    freezeTime();

    $this->artisan('whitelist:add', [
        'addresses' => ['10.0.0.0/8', 'AA-BB-CC-00-11-22'],
        '--label' => 'Contractor',
        '--until' => '+2 days',
        '--user' => '7',
    ])->assertSuccessful();

    $entry = IpAddressWhitelist::query()->sole();

    expect($entry->ip_addresses)->toBe(['10.0.0.0/8', 'aa:bb:cc:00:11:22'])
        ->and($entry->expires_at?->timestamp)->toBe(now()->addDays(2)->timestamp)
        ->and($entry->action)->toBe(EntryAction::Allow)
        ->and($entry->label)->toBe('Contractor')
        ->and($entry->user_id)->toBe(7);
});

it('blocks an address', function (): void {
    $this->artisan('whitelist:add', ['addresses' => ['10.0.0.66'], '--block' => true])->assertSuccessful();

    expect(IpAddressWhitelist::query()->sole()->action)->toBe(EntryAction::Block);
});

it('saves nothing when a value is wrong', function (array $arguments): void {
    $this->artisan('whitelist:add', $arguments)->assertFailed();

    expect(IpAddressWhitelist::query()->count())->toBe(0);
})->with([
    'address' => [['addresses' => ['10.0.0.1', 'nonsense']]],
    'date' => [['addresses' => ['10.0.0.1'], '--until' => 'someday-ish']],
]);

it('says which entry decides', function (string $ip, string $reason, int $code): void {
    config()->set('whitelist.block', ['10.0.0.66']);
    config()->set('whitelist.allow', ['10.0.0.0/8']);

    $this->artisan('whitelist:check', ['ip' => $ip])->expectsOutputToContain($reason)->assertExitCode($code);
})->with([
    'allowed' => ['10.0.0.1', 'Allowed by 10.0.0.0/8.', 0],
    'blocked' => ['10.0.0.66', 'Blocked by 10.0.0.66.', 1],
    'unknown' => ['8.8.8.8', 'Denied: no entry allows it.', 1],
    'not an address' => ['nonsense', 'is not an IP address', 2],
]);

it('says that the whitelist is off', function (): void {
    config()->set('whitelist.enabled', false);

    $this->artisan('whitelist:check', ['ip' => '8.8.8.8'])->expectsOutputToContain('The whitelist is off')->assertFailed();
});

it('removes an entry by its ID', function (): void {
    $entry = IpAddressWhitelist::query()->create(['ip_addresses' => ['10.0.0.1']]);

    $this->artisan('whitelist:remove', ['id' => (string) $entry->id])->assertSuccessful();

    expect(IpAddressWhitelist::query()->count())->toBe(0);
});

it('lets you choose the entry to remove', function (): void {
    $entry = IpAddressWhitelist::query()->create(['ip_addresses' => ['10.0.0.1'], 'label' => 'Office']);
    IpAddressWhitelist::query()->create(['ip_addresses' => ['10.0.0.2']]);

    $this->artisan('whitelist:remove')
        ->expectsQuestion('Which one should be removed?', (string) $entry->id)
        ->assertSuccessful();

    expect(IpAddressWhitelist::query()->sole()->ip_addresses)->toBe(['10.0.0.2']);
});

it('says when there is nothing to remove', function (): void {
    $this->artisan('whitelist:remove', ['id' => '9'])->expectsOutputToContain('There is nothing to remove.')->assertSuccessful();

    IpAddressWhitelist::query()->create(['ip_addresses' => ['10.0.0.1']]);

    $this->artisan('whitelist:remove', ['id' => '999'])->expectsOutputToContain('There is nothing with that ID.')->assertFailed();
});
