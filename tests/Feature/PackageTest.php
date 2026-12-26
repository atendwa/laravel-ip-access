<?php

declare(strict_types=1);

use Atendwa\IpAccess\Facades\IpAccess;
use Atendwa\IpAccess\Models\AccessEntry;
use Atendwa\IpAccess\Tests\Fixtures\User;
use Illuminate\Http\Request;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Schema;

it('reads comma-separated lists from the environment', function (): void {
    Env::getRepository()->set('IP_ACCESS_ALLOW', 'private, 203.0.113.0/24 ,');

    $config = require __DIR__ . '/../../config/ip-access.php';
    Env::getRepository()->clear('IP_ACCESS_ALLOW');

    expect($config)->toBeArray()
        ->toHaveKey('allow', ['private', '203.0.113.0/24'])
        ->toHaveKey('block', []);
});

it('answers through the facade', function (): void {
    config()->set('ip-access.allow', ['10.0.0.0/8']);
    $request = Request::create('/', server: ['REMOTE_ADDR' => '10.0.0.1']);

    expect(IpAccess::allows($request))->toBeTrue()
        ->and(IpAccess::decide('10.0.0.1')->pattern)->toBe('10.0.0.0/8');
});

it('knows the user of an entry', function (): void {
    $user = User::query()->create(['name' => 'Ann']);
    $user->accessEntries()->create(['ip_addresses' => ['10.0.0.1']]);

    expect(AccessEntry::query()->sole()->user?->is($user))->toBeTrue();
});

it('can roll its migrations back', function (): void {
    $this->artisan('migrate:reset')->assertSuccessful();

    expect(Schema::hasTable('ip_access_entries'))->toBeFalse();
});
