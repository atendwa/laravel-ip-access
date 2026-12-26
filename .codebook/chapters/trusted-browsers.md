---
title: Trusted browsers
summary: A cookie for people who move between networks.
kind: feature
needs: [from-request-to-answer]
---

An address says where somebody is, not who. People who work from many networks need something that travels with them. A MAC address does not: it
stays on its local network. So the browser gets a cookie.

```codebook
step: src/Actions/CreateDeviceLink.php#CreateDeviceLink.execute | An administrator makes a link, and a row that waits
step: src/Http/Controllers/TrustDeviceController.php#TrustDeviceController.show | Opening the link only asks
step: src/Actions/TrustDevice.php#TrustDevice.execute | Confirming uses up the link and makes the secret
step: src/Support/DeviceCookie.php#DeviceCookie.isTrusted | From then on the cookie is compared at each request that no address decides
```

## Opening the link changes nothing

Chat and mail programs open links to show a preview. If that were enough, the preview would use up the link. So a person must press the button.

## One link, one browser

```codebook
show: src/Actions/TrustDevice.php#TrustDevice.execute
focus: === 1
```

The link is found and used up in one statement, so two people who confirm at the same moment cannot both get in. Never split it into reading and
then saving.

## What is stored

Only hashes, of the link and of the secret in the cookie. Somebody who reads the table cannot use it. The secret is random and long, so a fast hash
is enough, and it can be looked up with an index.

> [!security]
> The cookie is not encrypted by Laravel. The global middleware stack runs before cookies are decrypted, and must be able to read it. It holds
> nothing but the random secret.

## One path is open to everyone

```codebook
show: src/Whitelist.php#Whitelist.isOpen
focus: DeviceCookie
```

The person who opens a link is not on an allowed network, that is the point. So the paths below `whitelist/trust` skip the check while trusted browsers
are on. Do not put anything else there.

```quiz
ask: Why does the page with the link ask for a click, instead of trusting the browser at once?
right: A chat or mail program that previews the link would use it up
wrong: The cookie can only be set by a form
wrong: The middleware blocks the first request to the page
why: The link works once. A preview opens it before the person does, but does not press a button.
```
