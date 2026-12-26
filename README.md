# atendwa/whitelist

[![PHP](https://img.shields.io/packagist/dependency-v/atendwa/whitelist/php?label=php&color=777BB4)](https://packagist.org/packages/atendwa/whitelist)
[![Laravel](https://img.shields.io/packagist/dependency-v/atendwa/whitelist/illuminate%2Fsupport?label=laravel&color=FF2D20)](https://packagist.org/packages/atendwa/whitelist)
[![Release](https://img.shields.io/packagist/v/atendwa/whitelist?label=release&color=007EC6)](https://packagist.org/packages/atendwa/whitelist)
[![Tests](https://github.com/atendwa/whitelist/actions/workflows/tests.yml/badge.svg?branch=develop)](https://github.com/atendwa/whitelist/actions/workflows/tests.yml)
[![Quality](https://github.com/atendwa/whitelist/actions/workflows/quality.yml/badge.svg?branch=develop)](https://github.com/atendwa/whitelist/actions/workflows/quality.yml)

Lets only approved addresses reach a Laravel application, or single routes of it. It is meant for internal tools: allow the
office network, block one machine in it, and let a contractor in until Friday.

## Requirements

- PHP 8.3, Laravel 12.20 or 13
- Filament 5, only for the screen that manages the entries

## Installation

```bash
composer require atendwa/whitelist
php artisan migrate
```

**Nobody is allowed until you add an entry**, so add your own network first:

```bash
php artisan whitelist:add 10.0.0.0/8 --label="Office network"
php artisan whitelist:check 10.0.0.5
```

Then guard the whole application in `bootstrap/app.php`:

```php
use Atendwa\Whitelist\Http\Middleware\AllowWhitelistedIps;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(AllowWhitelistedIps::class);
})
```

or only some routes:

```php
Route::middleware('whitelisted')->group(base_path('routes/internal.php'));
```

### Behind a proxy or load balancer

Set up Laravel's [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies) first, and name the proxy's own
address. Without it, every visitor appears to come from the proxy, and allowing `private` could let in the whole internet. With
`at: '*'`, a visitor who can reach the application directly can claim any address.

## Configuration

| Environment | Default | Meaning |
|---|---|---|
| `WHITELIST_ENABLED` | `true` | `false` lets everyone in |
| `WHITELIST_ALLOW` | none | addresses to allow, separated by commas |
| `WHITELIST_BLOCK` | none | addresses to block, separated by commas |
| `WHITELIST_DATABASE` | `true` | `false` uses only the two lists above, without a table |

`php artisan vendor:publish --tag=whitelist-config` publishes `config/whitelist.php`, which also has:

| Key | Default | Meaning |
|---|---|---|
| `except` | `[]` | paths that stay open to everyone, such as `up` or `webhooks/*` |
| `status`, `message` | `403` | the answer to a denied request; use `404` to hide that something is there |
| `user.title_attribute` | `name` | column that names a user on the Filament screen |
| `resource.*` | | cluster, group, sort and icon of the Filament screen |

## Usage

### Addresses

| Write | Matches |
|---|---|
| `203.0.113.7`, `2001:db8::1` | one address |
| `10.20.0.0/16`, `2001:db8::/32` | a subnet |
| `10.0.*.*`, `10.*.0.5` | any number in that place, IPv4 only |
| `10.0.0.10-10.0.0.50` | a range, both ends included |
| `private` | `10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16` and `fc00::/7` |
| `loopback` | `127.0.0.0/8` and `::1` |
| `aa:bb:cc:00:11:22` | a device, [with limits](#mac-addresses) |

A value that is none of these is an error, never skipped, so a mistake in a block list cannot leave a door open.

### How it is decided

1. An address that any entry blocks is denied, whatever else allows it.
2. An address that any entry allows gets in.
3. Everything else is denied.

Entries come from the environment, the config file and the database together.

### Exceptions

```bash
php artisan whitelist:add 10.0.0.66 --block --label="Guest printer"            # one machine in an allowed subnet
php artisan whitelist:add 198.51.100.4 --until="2027-01-31 17:00"              # stops by itself
php artisan whitelist:add 198.51.100.4 --user=12                               # only while user 12 is signed in
```

An entry for one user needs to know who is signed in, so put the middleware after `auth`: `['auth', 'whitelisted']`. In the global
stack nobody is signed in yet, and such entries do nothing.

### Different addresses for one route

```php
Route::get('/payroll', PayrollController::class)->middleware('whitelisted:10.20.0.0/16,loopback');
```

These replace everything that is allowed elsewhere, for this route. Blocks still apply.

### Commands

| Command | Purpose |
|---|---|
| `whitelist:add {addresses*}` | allow addresses; `--block`, `--label=`, `--user=`, `--until=` |
| `whitelist:check {ip}` | say whether an address gets in, and which entry decides it |
| `whitelist:remove {id?}` | remove an entry, chosen from a list without an ID |

Locked yourself out? The commands work on the server, and so does `WHITELIST_ENABLED=false`.

### Filament

```php
use Atendwa\Whitelist\WhitelistPlugin;

$panel->plugin(WhitelistPlugin::make());
```

The screen is closed until a user has the permissions `ViewAny`, `Create`, `Update`, `Delete` and `DeleteAny`, each followed by
`:IpAddressWhitelist`. These are the names Filament Shield uses by default. Without Shield, define them as gates:

```php
Gate::define('ViewAny:IpAddressWhitelist', fn (User $user): bool => $user->is_admin);
```

To guard a panel itself, add `AllowWhitelistedIps::class` to its `middleware()`. Livewire updates are checked too.

### In code

```php
use Atendwa\Whitelist\Facade\Whitelist;

Whitelist::allows($request);                 // bool
Whitelist::decide('10.0.0.5')->reason();     // "Allowed by 10.0.0.0/8."
```

Add the trait `Atendwa\Whitelist\Concerns\CanBeWhitelisted` to your user model for `$user->ips()`, the entries of that user. The rule
`Atendwa\Whitelist\Rules\ValidAddressPattern` validates an address in your own forms.

### MAC addresses

A MAC address does not travel past the first router, so a device can only be recognised while it is in the same network segment as
the server. **It cannot let you in from another network**; use a VPN for that, see below. The device may run any system, Windows
included. It works when:

- the server runs Linux, and PHP can read `/proc/net/arp`
- no router, proxy or container network sits between the device and the server
- the device connects over IPv4

Otherwise the entry matches nothing: allowing a device denies it, and **blocking a device does not stop it**. A MAC address is also easy to
copy. Use it for convenience in an office where addresses change, next to a login, not as proof of who somebody is.

### Access from anywhere

Give people a VPN, such as WireGuard or Tailscale, and allow its subnet. They keep the same address on every network:

```bash
php artisan whitelist:add 10.8.0.0/24 --label="WireGuard"
```

The application must be reached through the VPN too, or it sees the visitor's public address.

## Testing

```bash
composer install
composer quality         # Pint, Rector, Sloppy, PHPStan and Pest
composer test:coverage   # needs pcov
```

## Changelog

See [CHANGELOG.md](https://github.com/atendwa/whitelist/blob/develop/CHANGELOG.md), which also says how to upgrade from version 1.

## License

MIT. See [LICENSE.md](https://github.com/atendwa/whitelist/blob/develop/LICENSE.md).
