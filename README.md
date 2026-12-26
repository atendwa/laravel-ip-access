# atendwa/whitelist

[![PHP](https://img.shields.io/packagist/dependency-v/atendwa/whitelist/php?label=php&color=777BB4)](https://packagist.org/packages/atendwa/whitelist)
[![Laravel](https://img.shields.io/packagist/dependency-v/atendwa/whitelist/illuminate%2Fsupport?label=laravel&color=FF2D20)](https://packagist.org/packages/atendwa/whitelist)
[![Filament](https://img.shields.io/badge/filament-%5E5%20(optional)-FDAE4B)](https://filamentphp.com)
[![Release](https://img.shields.io/packagist/v/atendwa/whitelist?label=release&color=007EC6)](https://packagist.org/packages/atendwa/whitelist)
[![License](https://img.shields.io/packagist/l/atendwa/whitelist?label=license&color=97CA00)](https://github.com/atendwa/whitelist/blob/develop/LICENSE.md)
[![Tests](https://github.com/atendwa/whitelist/actions/workflows/tests.yml/badge.svg?branch=develop)](https://github.com/atendwa/whitelist/actions/workflows/tests.yml)
[![Quality](https://github.com/atendwa/whitelist/actions/workflows/quality.yml/badge.svg?branch=develop)](https://github.com/atendwa/whitelist/actions/workflows/quality.yml)

Lets only approved IP addresses, networks and browsers reach a Laravel application, or single routes of it. With optional Filament
screens.

## Requirements

- PHP 8.3 or newer
- Laravel 12.20 or newer, or 13
- Filament 5, only for the management screens

## Installation

```bash
composer require atendwa/whitelist
php artisan migrate
```

Nobody gets in until you allow somebody, so start with your own network:

```bash
php artisan whitelist:add 10.0.0.0/8 --label="Office"
php artisan whitelist:check 10.0.0.5
```

Then guard the whole application in `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(\Atendwa\Whitelist\Http\Middleware\AllowWhitelistedIps::class);
})
```

or some routes:

```php
Route::middleware('whitelisted')->group(base_path('routes/internal.php'));
```

**Behind a proxy or load balancer**, first set Laravel's [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies)
to the proxy's own address. Otherwise every visitor seems to come from the proxy, and allowing `private` can let everyone in.

## Configuration

| Environment | Default | Meaning |
|---|---|---|
| `WHITELIST_ENABLED` | `true` | `false` lets everyone in |
| `WHITELIST_ALLOW` | none | addresses to allow, separated by commas |
| `WHITELIST_BLOCK` | none | addresses to block, separated by commas |
| `WHITELIST_DATABASE` | `true` | `false` uses only the two lists above |
| `WHITELIST_DEVICES` | `false` | `true` turns on [trusted browsers](#trusted-browsers) |

`php artisan vendor:publish --tag=whitelist-config` publishes the other settings:

| Key | Default | Meaning |
|---|---|---|
| `except` | `[]` | paths open to everyone, such as `up` or `webhooks/*` |
| `status`, `message` | `403` | the answer to a denied request |
| `devices.days`, `devices.link_minutes` | `365`, `15` | how long a browser stays trusted, and how long its link works |
| `user.title_attribute` | `name` | column that names a user in Filament |
| `resource.*`, `device_resource.*` | | [where the pages go](#where-the-pages-go) in Filament |

## Usage

### Addresses

| Write | Matches |
|---|---|
| `203.0.113.7`, `2001:db8::1` | one address |
| `10.20.0.0/16`, `2001:db8::/32` | a subnet |
| `10.0.*.*` | any number in that place, IPv4 only |
| `10.0.0.10-10.0.0.50` | a range |
| `private` | `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `fc00::/7` |
| `loopback` | `127.0.0.0/8`, `::1` |
| `aa:bb:cc:00:11:22` | a device [on the server's own network](#mac-addresses) |

A blocked address is always denied. Otherwise one matching entry is enough to get in. Anything else that you write is an error, never
skipped.

### Exceptions

```bash
php artisan whitelist:add 10.0.0.66 --block                          # one machine in an allowed subnet
php artisan whitelist:add 198.51.100.4 --until="2027-01-31 17:00"    # for a while
php artisan whitelist:add 198.51.100.4 --user=12                     # only while user 12 is signed in
```

Entries for a user work only where the middleware runs after `auth`: `['auth', 'whitelisted']`.

A route can have its own addresses, instead of all others:

```php
Route::get('/payroll', PayrollController::class)->middleware('whitelisted:10.20.0.0/16,loopback');
```

### Trusted browsers

For people who move between networks. Set `WHITELIST_DEVICES=true`, then:

```bash
php artisan whitelist:trust "Ann, laptop"
```

This prints a link that works once, for 15 minutes. Whoever opens it and confirms gets in with that browser from any network, for a year
or until you run `whitelist:untrust`. Clearing the browser's cookies also ends it.

The link starts with `APP_URL`, so set that. Send the link privately, and serve the application over HTTPS: whoever has the cookie gets in.
Trusted browsers do not open a blocked address, or a route with its own addresses.

### Commands

| Command | Purpose |
|---|---|
| `whitelist:add {addresses*}` | allow addresses; `--block`, `--label=`, `--user=`, `--until=` |
| `whitelist:check {ip}` | say whether an address gets in, and why |
| `whitelist:remove {id?}` | remove an entry |
| `whitelist:trust {label}` | create a link for a browser |
| `whitelist:untrust {id?}` | stop trusting a browser |

Locked out? Run these on the server, or set `WHITELIST_ENABLED=false`.

### Filament

```php
use Atendwa\Whitelist\WhitelistPlugin;

$panel->plugin(WhitelistPlugin::make());
```

The screens need the permissions `ViewAny`, `Create`, `Update`, `Delete` and `DeleteAny`, followed by `:IpAddressWhitelist` or
`:TrustedDevice`, as Filament Shield names them. Without Shield, define them as gates:

```php
Gate::define('ViewAny:IpAddressWhitelist', fn (User $user): bool => $user->is_admin);
```

#### Where the pages go

```php
use Atendwa\Whitelist\Filament\Resources\TrustedDeviceResource;

WhitelistPlugin::make()
    ->cluster(Settings::class)
    ->navigationGroup('Security')
    ->navigationSort(20)
    ->navigationLabel('Trusted browsers', for: TrustedDeviceResource::class);
```

| Method | Config key | Without `for`, it sets |
|---|---|---|
| `cluster()` | `cluster` | both pages |
| `navigationGroup()` | `group` | both pages |
| `navigationParentItem()` | `parent_item` | both pages; the item must exist in the same group |
| `navigationSort()` | `sort` | both pages |
| `registerNavigation()` | `navigation` | both pages; `false` hides them from the menu |
| `navigationLabel()` | `label` | the whitelist page |
| `navigationIcon()`, `activeNavigationIcon()` | `icon`, `active_icon` | the whitelist page |
| `slug()` | `slug` | the whitelist page |

The plugin's settings hold for its own panel and win over the config. In the config, `resource` is the whitelist page and
`device_resource` the trusted browsers, which take the first five from `resource` when they have none.

#### Guard a panel

Add `AllowWhitelistedIps::class` to the panel's `middleware()`.

### In code

```php
use Atendwa\Whitelist\Facade\Whitelist;

Whitelist::allows($request);                 // bool
Whitelist::decide('10.0.0.5')->reason();     // "Allowed by 10.0.0.0/8."
```

- `Concerns\CanBeWhitelisted` on your user model adds `$user->ips()`, the entries of that user.
- `Rules\ValidAddressPattern` validates an address in your own forms.

### MAC addresses

A MAC address never leaves its local network, so this works only when the device connects over IPv4, with no router, proxy or container
network before the server, and the server runs Linux. Otherwise the entry matches nothing, and **a block does not block**. MAC addresses are
easy to copy. For access from other networks, use a trusted browser or a VPN.

## Testing

```bash
composer install
composer quality
```

How it works inside is in the [Codebook](https://github.com/atendwa/whitelist/tree/develop/.codebook/chapters).

## Changelog

See [CHANGELOG.md](https://github.com/atendwa/whitelist/blob/develop/CHANGELOG.md), with the steps to upgrade from version 1.

## License

MIT. See [LICENSE.md](https://github.com/atendwa/whitelist/blob/develop/LICENSE.md).
