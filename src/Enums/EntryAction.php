<?php

declare(strict_types=1);

namespace Atendwa\IpAccess\Enums;

enum EntryAction: string
{
    case Allow = 'allow';
    case Block = 'block';

    public function label(): string
    {
        return $this->name;
    }

    public function color(): string
    {
        return match ($this) {
            self::Allow => 'success',
            self::Block => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Block => 'heroicon-o-no-symbol',
            self::Allow => 'heroicon-o-check',
        };
    }
}
