---
title: Releasing
summary: How a change reaches the applications that use it.
kind: reference
---

1. A branch from `develop`, and a pull request to it. CI runs the tests with a coverage minimum of 95 %, the checks of `composer quality`, and PHP
   Insights with a minimum of 90.
2. Write what changed under `Unreleased` in `CHANGELOG.md`. A pattern that now matches more or fewer addresses is a **major** change, also when it looks
   like a fix: it opens or closes a door in somebody's application.
3. When it is time to release, rename `Unreleased` to `[2.1.0] - 2027-01-31`, with the right version and date, and merge `develop` into `main`.
   `.github/workflows/release.yml` then makes the tag `v2.1.0` and a release with that section as its text. Packagist takes the version from the tag.

Merging without a new version in the changelog releases nothing, and the run of `release.yml` says so. So merge every branch that belongs to the release
into `develop` first, and `develop` into `main` last.

GitHub allows only merge commits here. A squash makes a new commit that the other branch does not know, and the next release then conflicts with
itself. Nothing but `develop` goes into `main`.

The tests run on Laravel 13 with PHP 8.4, and on Laravel 12 with PHP 8.3. Pest 5 does not install next to Laravel 12, so `tests.yml` takes Pest 4 there.

## What people download

`.gitattributes` leaves out tests, tools and this book. A new file at the top must be added there, or it ends up in every `vendor` folder.

## Where to continue

- Denied requests are not recorded anywhere. An event would let an application log them.
- `ip-access:check` answers for addresses only. It cannot say whether a browser is trusted.
- The neighbour table is only read for IPv4.

A safe first task: a new group beside `private` and `loopback`, with examples in `tests/Unit/AddressPatternTest.php`.
