# atendwa/laravel-ip-access

[![PHP](https://img.shields.io/packagist/dependency-v/atendwa/laravel-ip-access/php?label=php&color=777BB4)](https://packagist.org/packages/atendwa/laravel-ip-access)
[![Laravel](https://img.shields.io/packagist/dependency-v/atendwa/laravel-ip-access/illuminate%2Fsupport?label=laravel&color=FF2D20)](https://packagist.org/packages/atendwa/laravel-ip-access)
[![Filament](https://img.shields.io/badge/filament-%5E5%20(optional)-FDAE4B)](https://filamentphp.com)
[![Release](https://img.shields.io/packagist/v/atendwa/laravel-ip-access?label=release&color=007EC6)](https://packagist.org/packages/atendwa/laravel-ip-access)
[![License](https://img.shields.io/packagist/l/atendwa/laravel-ip-access?label=license&color=97CA00)](https://github.com/atendwa/laravel-ip-access/blob/develop/LICENSE.md)
[![Tests](https://github.com/atendwa/laravel-ip-access/actions/workflows/tests.yml/badge.svg?branch=develop)](https://github.com/atendwa/laravel-ip-access/actions/workflows/tests.yml)
[![Quality](https://github.com/atendwa/laravel-ip-access/actions/workflows/quality.yml/badge.svg?branch=develop)](https://github.com/atendwa/laravel-ip-access/actions/workflows/quality.yml)

Lets only approved IP addresses, networks and browsers reach a Laravel application, or single routes of it. With optional Filament
screens.

<img class="filament-hidden" src="https://raw.githubusercontent.com/atendwa/laravel-ip-access/develop/art/cover.jpg" alt="IP Access for Laravel and Filament">

![The addresses that are allowed and blocked](https://raw.githubusercontent.com/atendwa/laravel-ip-access/develop/art/addresses.jpg)

![Allowing an address](https://raw.githubusercontent.com/atendwa/laravel-ip-access/develop/art/create.jpg)

## Requirements

- PHP 8.3 or newer
- Laravel 12.20 or newer, or 13
- Filament 5, only for the management screens

## Installation

```bash
composer require atendwa/laravel-ip-access
php artisan migrate
```

Nobody gets in until you allow somebody, so start with your own network:

```bash
php artisan ip-access:add 10.0.0.0/8 --label="Office"
php artisan ip-access:check 10.0.0.5
```

Then guard the whole application in `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(\Atendwa\IpAccess\Http\Middleware\RestrictIpAccess::class);
})
```

or some routes:

```php
Route::middleware('ip-access')->group(base_path('routes/internal.php'));
```

**Behind a proxy or load balancer**, first set Laravel's [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies)
to the proxy's own address. Otherwise every visitor seems to come from the proxy, and allowing `private` can let everyone in.

## Configuration

| Environment | Default | Meaning |
|---|---|---|
| `IP_ACCESS_ENABLED` | `true` | `false` lets everyone in |
| `IP_ACCESS_ALLOW` | none | addresses to allow, separated by commas |
| `IP_ACCESS_BLOCK` | none | addresses to block, separated by commas |
| `IP_ACCESS_DATABASE` | `true` | `false` uses only the two lists above |
| `IP_ACCESS_DEVICES` | `false` | `true` turns on [trusted browsers](#trusted-browsers) |

`php artisan vendor:publish --tag=ip-access-config` publishes the other settings:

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
php artisan ip-access:add 10.0.0.66 --block                          # one machine in an allowed subnet
php artisan ip-access:add 198.51.100.4 --until="2027-01-31 17:00"    # for a while
php artisan ip-access:add 198.51.100.4 --user=12                     # only while user 12 is signed in
```

Entries for a user work only where the middleware runs after `auth`: `['auth', 'ip-access']`.

A route can have its own addresses, instead of all others:

```php
Route::get('/payroll', PayrollController::class)->middleware('ip-access:10.20.0.0/16,loopback');
```

### Trusted browsers

For people who move between networks. Set `IP_ACCESS_DEVICES=true`, then:

```bash
php artisan ip-access:trust "Ann, laptop"
```

This prints a link that works once, for 15 minutes. Whoever opens it and confirms gets in with that browser from any network, for a year
or until you run `ip-access:untrust`. Clearing the browser's cookies also ends it.

The link starts with `APP_URL`, so set that. Send the link privately, and serve the application over HTTPS: whoever has the cookie gets in.
Trusted browsers do not open a blocked address, or a route with its own addresses.

### Commands

| Command | Purpose |
|---|---|
| `ip-access:add {addresses*}` | allow addresses; `--block`, `--label=`, `--user=`, `--until=` |
| `ip-access:check {ip}` | say whether an address gets in, and why |
| `ip-access:remove {id?}` | remove an entry |
| `ip-access:trust {label}` | create a link for a browser |
| `ip-access:untrust {id?}` | stop trusting a browser |

Locked out? Run these on the server, or set `IP_ACCESS_ENABLED=false`.

### Filament

```php
use Atendwa\IpAccess\IpAccessPlugin;

$panel->plugin(IpAccessPlugin::make());
```

The screens need the permissions `ViewAny`, `Create`, `Update`, `Delete` and `DeleteAny`, followed by `:AccessEntry` or
`:TrustedDevice`, as Filament Shield names them. Without Shield, define them as gates:

```php
Gate::define('ViewAny:AccessEntry', fn (User $user): bool => $user->is_admin);
```

#### Where the pages go

```php
use Atendwa\IpAccess\Filament\Resources\TrustedDeviceResource;

IpAccessPlugin::make()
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
| `navigationLabel()` | `label` | the address page |
| `navigationIcon()`, `activeNavigationIcon()` | `icon`, `active_icon` | the address page |
| `slug()` | `slug` | the address page |

The plugin's settings hold for its own panel and win over the config. In the config, `resource` is the address page and
`device_resource` the trusted browsers, which take the first five from `resource` when they have none.

#### Guard a panel

Add `RestrictIpAccess::class` to the panel's `middleware()`.

### In code

```php
use Atendwa\IpAccess\Facades\IpAccess;

IpAccess::allows($request);                 // bool
IpAccess::decide('10.0.0.5')->reason();     // "Allowed by 10.0.0.0/8."
```

- `Concerns\HasAccessEntries` on your user model adds `$user->accessEntries()`, the entries of that user.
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

How it works inside is in the [Codebook](https://github.com/atendwa/laravel-ip-access/tree/develop/.codebook/chapters).

## Changelog

See [CHANGELOG.md](https://github.com/atendwa/laravel-ip-access/blob/develop/CHANGELOG.md).

## License

MIT. See [LICENSE.md](https://github.com/atendwa/laravel-ip-access/blob/develop/LICENSE.md).
