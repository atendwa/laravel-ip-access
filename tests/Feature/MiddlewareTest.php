<?php

declare(strict_types=1);

use Atendwa\IpAccess\Enums\EntryAction;
use Atendwa\IpAccess\Exceptions\InvalidAddressPattern;
use Atendwa\IpAccess\Http\Middleware\RestrictIpAccess;
use Atendwa\IpAccess\Models\AccessEntry;
use Atendwa\IpAccess\Tests\Fixtures\User;
use Illuminate\Foundation\Auth\User as OtherUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use function Pest\Laravel\actingAs;
use function Pest\Laravel\withoutExceptionHandling;
use function Pest\Laravel\withServerVariables;

function statusFrom(string $ip, string $path = '/tool'): int
{
    return withServerVariables(['REMOTE_ADDR' => $ip])->get($path)->getStatusCode();
}

beforeEach(function (): void {
    Route::get('/tool', fn (): string => 'ok')->middleware('ip-access');
    Route::get('/office', fn (): string => 'ok')->middleware('ip-access:203.0.113.0/24,2001:db8::/32');
});

it('denies everyone until something is allowed', function (): void {
    expect(statusFrom('127.0.0.1'))->toBe(403);
});

it('allows addresses from the config', function (): void {
    config()->set('ip-access.allow', ['private']);

    expect(statusFrom('10.4.4.4'))->toBe(200)
        ->and(statusFrom('8.8.8.8'))->toBe(403);
});

it('allows addresses from the database', function (): void {
    AccessEntry::query()->create(['ip_addresses' => ['198.51.100.4', '10.0.*.*']]);

    expect(statusFrom('198.51.100.4'))->toBe(200)
        ->and(statusFrom('10.0.9.9'))->toBe(200)
        ->and(statusFrom('10.1.9.9'))->toBe(403);
});

it('keeps a blocked address out of an allowed subnet', function (): void {
    config()->set('ip-access.allow', ['10.0.0.0/8']);
    config()->set('ip-access.block', ['10.0.0.66']);
    AccessEntry::query()->create(['ip_addresses' => ['10.0.0.67'], 'action' => EntryAction::Block]);

    expect(statusFrom('10.0.0.65'))->toBe(200)
        ->and(statusFrom('10.0.0.66'))->toBe(403)
        ->and(statusFrom('10.0.0.67'))->toBe(403);
});

it('ignores an entry that has expired', function (): void {
    AccessEntry::query()->create(['ip_addresses' => ['198.51.100.4'], 'expires_at' => now()->addHour()]);

    expect(statusFrom('198.51.100.4'))->toBe(200);

    $this->travel(2)->hours();

    expect(statusFrom('198.51.100.4'))->toBe(403);
});

it('applies a personal entry to that user only', function (): void {
    [$ann, $ben] = [User::query()->create(['name' => 'Ann']), User::query()->create(['name' => 'Ben'])];
    $ann->accessEntries()->create(['ip_addresses' => ['198.51.100.4']]);

    expect(statusFrom('198.51.100.4'))->toBe(403);

    actingAs($ben);
    expect(statusFrom('198.51.100.4'))->toBe(403);

    actingAs($ann);
    expect(statusFrom('198.51.100.4'))->toBe(200);
});

it('does not give a personal entry to another kind of user with the same ID', function (): void {
    $ann = User::query()->create(['name' => 'Ann']);
    $ann->accessEntries()->create(['ip_addresses' => ['198.51.100.4']]);

    actingAs((new OtherUser)->forceFill(['id' => $ann->id]));

    expect(statusFrom('198.51.100.4'))->toBe(403);
});

it('uses the addresses on the route instead of the shared ones', function (): void {
    config()->set('ip-access.allow', ['private']);
    config()->set('ip-access.block', ['203.0.113.9']);

    expect(statusFrom('2001:db8::5', '/office'))->toBe(200)
        ->and(statusFrom('203.0.113.8', '/office'))->toBe(200)
        ->and(statusFrom('203.0.113.9', '/office'))->toBe(403)
        ->and(statusFrom('10.0.0.1', '/office'))->toBe(403);
});

it('leaves out the paths in the config', function (): void {
    config()->set('ip-access.except', ['too*']);

    expect(statusFrom('8.8.8.8'))->toBe(200)
        ->and(statusFrom('8.8.8.8', '/office'))->toBe(403);
});

it('allows everyone when it is off', function (): void {
    config()->set('ip-access.enabled', false);

    expect(statusFrom('8.8.8.8'))->toBe(200);
});

it('answers with the status in the config', function (): void {
    config()->set('ip-access.status', 404);

    expect(statusFrom('8.8.8.8'))->toBe(404);
});

it('does not touch the database when that is off', function (): void {
    config()->set('ip-access.allow', ['private']);
    config()->set('ip-access.database', false);
    DB::enableQueryLog();

    expect(statusFrom('10.0.0.1'))->toBe(200)
        ->and(DB::getQueryLog())->toBeEmpty();
});

it('asks the database once per request', function (): void {
    AccessEntry::query()->create(['ip_addresses' => ['private']]);
    DB::enableQueryLog();
    statusFrom('10.0.0.1');

    expect(DB::getQueryLog())->toHaveCount(1);
});

it('fails instead of skipping a mistake in the block list', function (): void {
    config()->set('ip-access.allow', ['private']);
    config()->set('ip-access.block', ['10.0.0.0/99']);

    withoutExceptionHandling();
    statusFrom('10.0.0.1');
})->throws(InvalidAddressPattern::class);

it('also guards the updates of Livewire components', function (): void {
    expect(Livewire::getPersistentMiddleware())->toContain(RestrictIpAccess::class);
});
