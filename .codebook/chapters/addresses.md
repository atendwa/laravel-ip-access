---
title: What an address can be
summary: How a pattern is read, and what to do when you add another kind.
kind: concept
needs: [from-request-to-answer]
---

```codebook
show: src/Support/AddressPattern.php#AddressPattern.isValid
```

A pattern is checked when it is made, so one that exists is valid. The model, the form, the command and the middleware all make one, which is
why there is no second place with rules.

To add a kind, add it here and in `matches()`, in the same order, and give it examples in all three lists of
`tests/Unit/AddressPatternTest.php`. The list of what must **not** match matters most.

## private is our own list

```codebook
show: src/Support/AddressPattern.php#AddressPattern.GROUPS
```

Symfony has `IpUtils::PRIVATE_SUBNETS`, but it holds more than office networks, such as link-local addresses. Here the word means only
what the README says.

## IPv4 in the clothes of IPv6

A server that listens on both may report `10.0.0.5` as `::ffff:10.0.0.5`. `normaliseIp()` turns it back before anything is compared. A pattern
may not be written that way: it could never match, and a block that never matches is a hole.

## Devices

```codebook
show: src/Support/MacAddressResolver.php#MacAddressResolver.find
focus: COMPLETE
```

The address of a device is only in the neighbour table of the server, and only for its own network segment. A row without the flag is a
device that never answered, with zeros as its address. The file is read only when a MAC address is among the patterns.
