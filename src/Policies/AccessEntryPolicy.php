<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Policies;

final class AccessEntryPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'AccessEntry';
    }
}
