# Changelog

All notable changes to `atendwa/whitelist` are documented here, in the form of [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [2.0.0] - 2026-12-26

### Added

- Subnets, ranges, wildcards such as `10.0.*.*`, the groups `private` and `loopback`, IPv6 and, within limits, MAC addresses.
- Entries for everyone, and lists in the environment or config file. Version 1 only knew entries of a signed-in user.
- Entries can have a label and a time at which they stop.
- Trusted browsers: a link that works once lets one browser in from any network. Off until `WHITELIST_DEVICES=true`.
- The plugin and the config choose the cluster, group, parent item, sort, label, icons and address of the Filament pages, for each panel.
- `whitelisted:10.0.0.0/8` gives one route its own addresses.
- Settings to turn it off, leave out paths, work without a table, and choose the answer to a denied request.
- Commands `whitelist:add`, `whitelist:check`, `whitelist:remove`, `whitelist:trust` and `whitelist:untrust`.

### Changed

- The package installs from Packagist: it no longer needs `atendwa/support` and `atendwa/filakit`, which are not published there.
- **Breaking:** needs PHP 8.3 and Laravel 12.20 or 13. Filament is optional, and must be version 5.
- **Breaking:** an entry of a user adds to what everyone is allowed. A signed-in user without entries is no longer always denied.
- **Breaking:** `Whitelist::allows()` takes the request instead of a model. `authorize()` and `denies()` are gone.
- **Breaking:** the Filament screen is one page, and asks for permissions such as `ViewAny:IpAddressWhitelist`.
- The publish tags are `whitelist-config` and `whitelist-migrations`.

### Fixed

- The `whitelisted` middleware name works. It was registered as a class alias, so routes could not use it.
- A guest is judged by address instead of always being denied.
- The view and edit pages of the Filament screen had routes that could not match.
- The user relation no longer expects `App\Models\User`.

### Removed

- `whitelist:install`, the empty `Whitelistable` contract, and the settings `user.is_required` and
  `resource.record_title_attribute`.

### Upgrading from 1.0

1. Run `php artisan migrate`. Your entries are kept.
2. Publish the config again, or remove the settings listed under Removed.
3. Check who is allowed with `php artisan whitelist:check {ip} --user={id}` before you deploy.

## 1.0.0 - 2025-06-01

- First release.

[2.0.0]: https://github.com/atendwa/whitelist/compare/1.0.0...v2.0.0
