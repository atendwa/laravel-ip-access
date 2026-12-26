<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Tests\Fixtures;

use Atendwa\IpAccess\Concerns\HasAccessEntries;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * @property int $id
 * @property string $name
 */
final class User extends Authenticatable implements FilamentUser
{
    use HasAccessEntries;

    public $timestamps = false;

    protected $fillable = ['name'];

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }
}
