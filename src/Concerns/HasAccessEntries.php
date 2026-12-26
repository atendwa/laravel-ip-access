<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Concerns;

use Atendwa\IpAccess\Models\AccessEntry;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasAccessEntries
{
    /**
     * @return HasMany<AccessEntry, $this>
     */
    public function accessEntries(): HasMany
    {
        return $this->hasMany(AccessEntry::class, 'user_id');
    }
}
