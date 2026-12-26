<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Policies;

use Illuminate\Contracts\Auth\Access\Authorizable;

abstract class PermissionPolicy
{
    public function viewAny(Authorizable $user): bool
    {
        return $user->can('ViewAny:' . $this->subject());
    }

    public function view(Authorizable $user): bool
    {
        return $user->can('View:' . $this->subject());
    }

    public function create(Authorizable $user): bool
    {
        return $user->can('Create:' . $this->subject());
    }

    public function update(Authorizable $user): bool
    {
        return $user->can('Update:' . $this->subject());
    }

    public function delete(Authorizable $user): bool
    {
        return $user->can('Delete:' . $this->subject());
    }

    public function deleteAny(Authorizable $user): bool
    {
        return $user->can('DeleteAny:' . $this->subject());
    }

    abstract protected function subject(): string;
}
