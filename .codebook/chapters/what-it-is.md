---
title: What it is
summary: A middleware that denies every address nobody allowed.
kind: introduction
---

Internal tools often sit on a server that more people can reach than should. This package answers one question for each request: is
this address allowed? For how to use it, read the README.

**The rule that must never break: when in doubt, deny.** No entries means nobody gets in, and an entry the package cannot understand is an
error, not something to skip.

| You want to change | Go to |
|---|---|
| Who gets in, and which entry wins | [IpAccess](src/IpAccess.php#IpAccess) |
| What can be written as an address | [AddressPattern](src/Support/AddressPattern.php#AddressPattern) |
| How a device is recognised | [MacAddressResolver](src/Support/MacAddressResolver.php#MacAddressResolver) |
| How a browser becomes trusted | [TrustDevice](src/Actions/TrustDevice.php#TrustDevice) and [DeviceCookie](src/Support/DeviceCookie.php#DeviceCookie) |
| The answer to a denied request | [RestrictIpAccess](src/Http/Middleware/RestrictIpAccess.php#RestrictIpAccess) |
| The table | [AccessEntry](src/Models/AccessEntry.php#AccessEntry) and `database/migrations` |
| The Filament screens | [AccessEntryResource](src/Filament/Resources/AccessEntryResource.php#AccessEntryResource) and [TrustedDeviceResource](src/Filament/Resources/TrustedDeviceResource.php#TrustedDeviceResource) |
| Where those screens appear | [IpAccessPlugin](src/IpAccessPlugin.php#IpAccessPlugin) and [HasIpAccessNavigation](src/Filament/Concerns/HasIpAccessNavigation.php#HasIpAccessNavigation) |

## Words

An **entry** is a row in the table: one or more addresses with an action, and optionally a label, a user and an end. A **pattern** is one
address as somebody wrote it, such as `10.0.0.0/8`.

## Run it here

```bash
composer install
composer quality         # Pint, Rector, Sloppy, PHPStan and Pest
composer test:coverage   # needs pcov
```

The tests take a few seconds and need no application: they bring their own panel, user and neighbour table. To see it in a real app, install
the folder there as a Composer `path` repository.

Filament is optional. Only `IpAccessPlugin` and `src/Filament` may use it, and an arch test looks for that.

```list
of: packages
illuminate/support: Fixes which versions of Laravel work. 12.20 is the lowest tried that has the attribute `UsePolicy`.
laravel/prompts: The list that `ip-access:remove` shows.
illuminate/console: The commands.
illuminate/database: The table and its migrations.
illuminate/http: The request and the page that trusts a browser, and through it Symfony's `IpUtils`, which compares subnets.
```

```list
of: commands
ip-access:check: The first thing to run when somebody cannot get in. It ends with an error when the address is denied.
```
