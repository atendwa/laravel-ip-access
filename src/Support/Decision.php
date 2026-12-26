<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Support;

final readonly class Decision
{
    public function __construct(public bool $isAllowed, public ?string $pattern = null) {}

    public function isBlocked(): bool
    {
        return ! $this->isAllowed && filled($this->pattern);
    }

    public function reason(): string
    {
        return match (true) {
            blank($this->pattern) => 'Denied: no entry allows it.',
            $this->isAllowed => "Allowed by {$this->pattern}.",
            default => "Blocked by {$this->pattern}.",
        };
    }
}
