<?php

declare(strict_types=1);

use Atendwa\Whitelist\Actions\CreateDeviceLink;
use Atendwa\Whitelist\Actions\TrustDevice;
use Atendwa\Whitelist\Http\Middleware\AllowWhitelistedIps;
use Atendwa\Whitelist\Models\TrustedDevice;
use Atendwa\Whitelist\Support\DeviceCookie;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withServerVariables;
use function Pest\Laravel\withUnencryptedCookie;

function newDeviceLink(): string
{
    return app(CreateDeviceLink::class)->execute('Ann, laptop');
}

function newDeviceToken(): string
{
    return (string) app(TrustDevice::class)->execute(Str::afterLast(newDeviceLink(), '/'));
}

function statusWithDevice(string $token, string $path = '/tool'): int
{
    return withUnencryptedCookie(DeviceCookie::NAME, $token)->get($path)->getStatusCode();
}

beforeEach(function (): void {
    Route::get('/tool', fn (): string => 'ok')->middleware('whitelisted');
    Route::get('/web-tool', fn (): string => 'ok')->middleware(['web', 'whitelisted']);
    Route::get('/office', fn (): string => 'ok')->middleware('whitelisted:private');

    withServerVariables(['REMOTE_ADDR' => '8.8.8.8']);
});

it('trusts a browser that opened its link, on any network', function (): void {
    $link = newDeviceLink();

    get($link)->assertOk()->assertSee('Ann, laptop')->assertHeader('Referrer-Policy', 'no-referrer');

    $cookie = post($link)->assertRedirect('/')->getCookie(DeviceCookie::NAME, decrypt: false);
    $token = (string) $cookie?->getValue();

    expect($cookie?->isHttpOnly())->toBeTrue()
        ->and($cookie?->getSameSite())->toBe('lax')
        ->and(statusWithDevice($token, '/web-tool'))->toBe(200)
        ->and(statusWithDevice($token))->toBe(200);
});

it('sends the cookie over HTTPS only when the page was', function (): void {
    $link = Str::replaceFirst('http://', 'https://', newDeviceLink());

    expect(post($link)->getCookie(DeviceCookie::NAME, decrypt: false)?->isSecure())->toBeTrue();
});

it('opens the link when the whole application is guarded', function (): void {
    app(Kernel::class)->pushMiddleware(AllowWhitelistedIps::class);

    get('/web-tool')->assertForbidden();
    get(newDeviceLink())->assertOk();
});

it('trusts nobody when the link is only looked at', function (): void {
    get(newDeviceLink())->assertCookieMissing(DeviceCookie::NAME);

    expect(TrustedDevice::query()->sole()->status())->toBe('Waiting');
});

it('accepts a link once', function (): void {
    $link = newDeviceLink();

    post($link)->assertRedirect();
    post($link)->assertNotFound()->assertCookieMissing(DeviceCookie::NAME);
    get($link)->assertNotFound();
});

it('refuses a link that is too old', function (): void {
    $link = newDeviceLink();
    $this->travel(16)->minutes();

    get($link)->assertNotFound();
    post($link)->assertNotFound();

    expect(TrustedDevice::query()->sole()->status())->toBe('Link expired');
});

it('refuses a cookie it did not give', function (): void {
    newDeviceToken();
    $stored = (string) TrustedDevice::query()->sole()->token_hash;

    expect(statusWithDevice('made up'))->toBe(403)
        ->and(statusWithDevice($stored))->toBe(403)
        ->and(statusWithDevice(''))->toBe(403);
});

it('stores no secret that could be used', function (): void {
    $token = newDeviceToken();
    $link = Str::afterLast(newDeviceLink(), '/');

    expect(DB::table('whitelist_devices')->get()->toJson())->not->toContain($token)
        ->not->toContain($link);
});

it('stops when the device is removed or its time is over', function (): void {
    $token = newDeviceToken();
    $this->travel(364)->days();

    expect(statusWithDevice($token))->toBe(200);

    $this->travel(2)->days();

    expect(statusWithDevice($token))->toBe(403)
        ->and(TrustedDevice::query()->sole()->status())->toBe('Expired');

    $token = newDeviceToken();
    TrustedDevice::query()->delete();

    expect(statusWithDevice($token))->toBe(403);
});

it('does not open a blocked address or a route with its own addresses', function (): void {
    $token = newDeviceToken();

    expect(statusWithDevice($token, '/office'))->toBe(403);

    config()->set('whitelist.block', ['8.8.8.8']);

    expect(statusWithDevice($token))->toBe(403);
});

it('ignores trusted devices when they are off', function (): void {
    $token = newDeviceToken();
    config()->set('whitelist.devices.enabled', false);

    expect(statusWithDevice($token))->toBe(403);
});

it('writes down the last use at most once an hour', function (): void {
    $token = newDeviceToken();
    $first = now()->startOfSecond();
    $this->travelTo($first);
    statusWithDevice($token);
    $this->travel(30)->minutes();
    statusWithDevice($token);

    expect(TrustedDevice::query()->sole()->last_used_at?->equalTo($first))->toBeTrue();

    $this->travel(31)->minutes();
    statusWithDevice($token);

    expect(TrustedDevice::query()->sole()->last_used_at?->isAfter($first))->toBeTrue();
});

it('creates a link from the command line', function (): void {
    $this->artisan('whitelist:trust', ['label' => 'Ann'])->expectsOutputToContain('/whitelist/trust/')->assertSuccessful();

    config()->set('whitelist.devices.enabled', false);

    $this->artisan('whitelist:trust', ['label' => 'Ben'])->expectsOutputToContain('are off')->assertFailed();

    expect(TrustedDevice::query()->sole()->label)->toBe('Ann');
});

it('stops trusting a device from the command line', function (): void {
    $this->artisan('whitelist:untrust')->expectsOutputToContain('There is nothing to remove.')->assertSuccessful();

    newDeviceToken();
    $id = (string) TrustedDevice::query()->sole()->id;

    $this->artisan('whitelist:untrust', ['id' => '999'])->assertFailed();
    $this->artisan('whitelist:untrust')
        ->expectsQuestion('Which one should be removed?', $id)
        ->assertSuccessful();

    expect(TrustedDevice::query()->count())->toBe(0);
});
