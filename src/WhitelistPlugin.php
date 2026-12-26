<?php

declare(strict_types=1);

namespace Atendwa\Whitelist;

use Atendwa\Whitelist\Filament\Resources\IpAddressWhitelistResource;
use Filament\Contracts\Plugin;
use Filament\Panel;

final class WhitelistPlugin implements Plugin
{
    public static function make(): self
    {
        return new self;
    }

    public function getId(): string
    {
        return 'whitelist';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([IpAddressWhitelistResource::class]);
    }

    public function boot(Panel $panel): void {}
}
