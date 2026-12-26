<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Policies;

use Illuminate\Contracts\Auth\Access\Authorizable;

class IpAddressWhitelistPolicy
{
    public function viewAny(Authorizable $user): bool
    {
        return $user->can('ViewAny:IpAddressWhitelist');
    }

    public function view(Authorizable $user): bool
    {
        return $user->can('View:IpAddressWhitelist');
    }

    public function create(Authorizable $user): bool
    {
        return $user->can('Create:IpAddressWhitelist');
    }

    public function update(Authorizable $user): bool
    {
        return $user->can('Update:IpAddressWhitelist');
    }

    public function delete(Authorizable $user): bool
    {
        return $user->can('Delete:IpAddressWhitelist');
    }

    public function deleteAny(Authorizable $user): bool
    {
        return $user->can('DeleteAny:IpAddressWhitelist');
    }
}
