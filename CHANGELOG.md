# Changelog

All notable changes to `atendwa/laravel-ip-access` are documented here, in the form of [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [2.0.0] - 2026-12-26

A new package that replaces `atendwa/whitelist`. Every name is new, tables included, so there is no upgrade: remove the old package and install
this one.

### Added

- Allows or blocks addresses, subnets, ranges, wildcards such as `10.0.*.*`, the groups `private` and `loopback`, IPv6 and, within limits, MAC
  addresses.
- Entries for everyone or for one user, with a label and a time at which they stop, in the database, the environment or the config file.
- Trusted browsers: a link that works once lets one browser in from any network. Off until `IP_ACCESS_DEVICES=true`.
- `ip-access:10.0.0.0/8` gives one route its own addresses.
- Settings to turn it off, leave out paths, work without a table, and choose the answer to a denied request.
- Commands `ip-access:add`, `ip-access:check`, `ip-access:remove`, `ip-access:trust` and `ip-access:untrust`.
- Optional screens for Filament 5. The plugin and the config choose their cluster, group, parent item, sort, label, icons and address, for each
  panel.

### Changed

- Needs PHP 8.3 and Laravel 12.20 or 13, and nothing that is missing from Packagist.

## 1.0.0 - 2025-06-01

- First release, as `atendwa/whitelist`.

[2.0.0]: https://github.com/atendwa/laravel-ip-access/releases/tag/v2.0.0
