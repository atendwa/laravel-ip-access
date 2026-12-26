<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Policies;

final class IpAddressWhitelistPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'IpAddressWhitelist';
    }
}
