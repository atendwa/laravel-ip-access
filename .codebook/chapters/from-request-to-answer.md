---
title: From request to answer
summary: What happens between the middleware and the 403.
kind: feature
needs: [what-it-is]
---

```codebook
step: src/Http/Middleware/AllowWhitelistedIps.php#AllowWhitelistedIps.handle | The request arrives, with the addresses written on the route, if any
step: src/Whitelist.php#Whitelist.allows | Everyone gets in when it is off, or when the path is in `except`
step: src/Whitelist.php#Whitelist.decide | Blocks first, then what is allowed
step: src/Support/AddressPattern.php#AddressPattern.matches | Each pattern is compared with the address
step: src/Support/DeviceCookie.php#DeviceCookie.isTrusted | Only when no address decided it: does the browser have a cookie?
```

## A block always wins

```codebook
show: src/Whitelist.php#Whitelist.decide
focus: $blockedBy
```

That is what makes exceptions possible: allow a subnet, block one machine in it. Addresses on a route replace what is allowed elsewhere,
but never the blocks.

`decide()` knows nothing about the request, so `whitelist:check` uses the same code as the middleware. Keep it so: a command that explains
a decision must not make its own.

## The database is asked once

Each request that is checked runs one query, for the entries that have not expired and belong to everyone or to this user. A second one follows only
when no entry decides and the browser sent a cookie. There is no cache:
a removed entry stops at the next request, and nothing has to be cleared. If that query ever costs too much, a cache must respect
`expires_at`.

```quiz
ask: A machine must be kept out of an allowed subnet. Which part of the code guarantees that no other entry lets it in?
right: src/Whitelist.php#Whitelist.decide
wrong: src/Support/AddressPattern.php#AddressPattern.matches
wrong: src/Models/IpAddressWhitelist.php#IpAddressWhitelist.appliesTo
why: The order in decide() does it. The others only say whether one pattern fits, or which entries are read.
```
