---
title: Traps
summary: Looks safe and is not, or looks odd and is right.
kind: reference
needs: [from-request-to-answer]
---

## The address is what Laravel believes

The package uses `$request->ip()`. Behind a proxy that is not in Laravel's trusted proxies, every visitor has the address of the proxy, which is
often private. Then `private` allows everyone. The package cannot see this from the inside, so the README says it before anything else.

## Entries of a user need a session

```codebook
show: src/Whitelist.php#Whitelist.userId
focus: instanceof
```

In the global middleware stack nobody is signed in yet, so entries for one user do nothing there. The check on the class is for applications with
two kinds of users: an administrator with ID 5 must not get the entries of customer 5.

## Livewire

```codebook
show: src/Providers/WhitelistServiceProvider.php#WhitelistServiceProvider.boot
focus: addPersistentMiddleware
```

Livewire sends its updates to its own route, without the middleware of the page. Without this line, somebody who opened a page in the office could
keep using it at home.

> [!careful]
> Blocking a MAC address does nothing when the device is behind a router or uses IPv6. There is no error, because the package cannot tell.

## Which panel is it?

```codebook
show: src/Filament/Concerns/HasWhitelistNavigation.php#HasWhitelistNavigation.registerRoutes
```

The plugin's settings belong to one panel, but Filament asks a resource for its cluster without saying which panel it means. While it registers pages and
routes, no panel is the current one. `WhitelistPlugin.whileOn` fills that in. Without it, a second panel gets the routes of the default panel, and links to
it break. Writing the settings into the config instead would look simpler, and the last panel would win for all.

## The first migration was changed

`2025_05_10_045234_create_ip_address_whitelists_table` differs from version 1: it no longer needs `atendwa/support`, and the user column follows the
key of the user model. Applications that already ran it keep their old column. Everything new since then is in later migrations, and must be.

```quiz
ask: Somebody guards the whole application in the global stack. An entry for one user has no effect. Why?
right: Nobody is signed in yet when the global stack runs
wrong: Entries for one user only work on the Filament screen
wrong: The entry must also be in the config file
why: The session starts later, in the group `web`. The middleware must come after `auth` for such entries.
```
