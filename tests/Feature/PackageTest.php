<?php

declare(strict_types=1);

use Atendwa\Whitelist\Facade\Whitelist;
use Atendwa\Whitelist\Models\IpAddressWhitelist;
use Atendwa\Whitelist\Tests\Fixtures\User;
use Illuminate\Http\Request;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Schema;

it('reads comma-separated lists from the environment', function (): void {
    Env::getRepository()->set('WHITELIST_ALLOW', 'private, 203.0.113.0/24 ,');

    $config = require __DIR__ . '/../../config/whitelist.php';
    Env::getRepository()->clear('WHITELIST_ALLOW');

    expect($config)->toBeArray()
        ->toHaveKey('allow', ['private', '203.0.113.0/24'])
        ->toHaveKey('block', []);
});

it('answers through the facade', function (): void {
    config()->set('whitelist.allow', ['10.0.0.0/8']);
    $request = Request::create('/', server: ['REMOTE_ADDR' => '10.0.0.1']);

    expect(Whitelist::allows($request))->toBeTrue()
        ->and(Whitelist::decide('10.0.0.1')->pattern)->toBe('10.0.0.0/8');
});

it('knows the user of an entry', function (): void {
    $user = User::query()->create(['name' => 'Ann']);
    $user->ips()->create(['ip_addresses' => ['10.0.0.1']]);

    expect(IpAddressWhitelist::query()->sole()->user?->is($user))->toBeTrue();
});

it('keeps entries saved by version 1', function (): void {
    IpAddressWhitelist::query()->toBase()->insert(['ip_addresses' => '["203.0.113.7"]', 'action' => 'whitelist']);

    expect(Whitelist::decide('203.0.113.7')->isAllowed)->toBeTrue();
});

it('can roll its migrations back', function (): void {
    $this->artisan('migrate:reset')->assertSuccessful();

    expect(Schema::hasTable('ip_address_whitelists'))->toBeFalse();
});
