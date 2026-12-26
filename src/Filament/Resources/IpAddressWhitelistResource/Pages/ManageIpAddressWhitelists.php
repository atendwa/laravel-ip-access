<?php

declare(strict_types=1);

namespace Atendwa\Whitelist\Filament\Resources\IpAddressWhitelistResource\Pages;

use Atendwa\Whitelist\Filament\Resources\IpAddressWhitelistResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Override;

final class ManageIpAddressWhitelists extends ManageRecords
{
    protected static string $resource = IpAddressWhitelistResource::class;

    #[Override]
    public function getSubheading(): string
    {
        return 'You are connected from ' . request()->ip();
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->slideOver(),
        ];
    }
}
