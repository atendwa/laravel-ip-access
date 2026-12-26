<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Policies;

final class TrustedDevicePolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'TrustedDevice';
    }
}
