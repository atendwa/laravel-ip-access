<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Enums;

enum EntryAction: string
{
    case Allow = 'whitelist';
    case Block = 'blacklist';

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
